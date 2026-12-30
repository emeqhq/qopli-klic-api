<?php

declare(strict_types=1);

namespace Qopli\KlicApi;

use GuzzleHttp\Psr7\AppendStream;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Config\Repository as Config;
use JsonException;
use Psr\Http\Message\StreamInterface;
use Qopli\KlicApi\Auth\AuthConnector;
use Qopli\KlicApi\Auth\OAuthAuthenticator;
use Qopli\KlicApi\Contracts\KlicCredentialResolver;
use Qopli\KlicApi\Contracts\TokenStore;
use Qopli\KlicApi\Data\Aanvraag;
use Qopli\KlicApi\Data\AanvraagNummers;
use Qopli\KlicApi\Data\AanvraagResultaat;
use Qopli\KlicApi\Data\AccessToken;
use Qopli\KlicApi\Data\IngediendeAanvraag;
use Qopli\KlicApi\Data\Levering;
use Qopli\KlicApi\Enums\Environment;
use Qopli\KlicApi\Exceptions\ApiException;
use Qopli\KlicApi\Exceptions\KlicException;
use Qopli\KlicApi\Exceptions\TransportException;
use Qopli\KlicApi\Http\KlicConnector;
use Qopli\KlicApi\Http\Request\DownloadLevering;
use Qopli\KlicApi\Http\Request\GetAanvraag;
use Qopli\KlicApi\Http\Request\GetLeveringen;
use Qopli\KlicApi\Http\Request\GetResultaat;
use Qopli\KlicApi\Http\Request\SubmitAanvraag;
use RuntimeException;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Request;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * Hoofd-client voor de KLIC B2B-aanvraag en -levering.
 */
class Klic
{
    public function __construct(
        private readonly KlicCredentialResolver $resolver,
        private readonly TokenStore $tokenStore,
        private readonly AuthConnector $authConnector,
        private readonly CacheFactory $cacheFactory,
        private readonly Config $config,
    ) {
    }

    /**
     * De login-URL voor de browser van de gebruiker; de host bewaart en controleert de state.
     * De Kadaster-docs tonen `client_secret` in de URL. Zet `$includeClientSecret` alleen aan als
     * het Kadaster de login zonder weigert: een URL belandt in browsergeschiedenis en logs.
     */
    public function authorizeUrl(string $state, bool $includeClientSecret = false): string
    {
        $credentials = $this->resolver->resolve();

        return AuthConnector::BASE_URL . '/authorize?' . http_build_query([
            'response_type' => 'code',
            'client_id'     => $credentials->clientId,
            ...($includeClientSecret ? ['client_secret' => $credentials->clientSecret()] : []),
            'redirect_uri' => $credentials->redirectUri,
            'scope'        => $this->environment()->scope(),
            'state'        => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Wisselt de code in voor de eerste tokenbundle. Slaat niets op: dat doet de host.
     */
    public function exchangeAuthorizationCode(#[SensitiveParameter] string $code): AccessToken
    {
        return $this->authConnector->exchangeCode($this->resolver->resolve(), $code);
    }

    public function authenticator(): OAuthAuthenticator
    {
        return new OAuthAuthenticator(
            credentials: $this->resolver->resolve(),
            tokenStore: $this->tokenStore,
            authConnector: $this->authConnector,
            cacheFactory: $this->cacheFactory,
            lockStore: $this->config->get('klic.cache.lock_store'),
            safetyMarginSeconds: (int) $this->config->get('klic.cache.ttl_safety_margin'),
        );
    }

    /**
     * Dient een aanvraag in. Het Kadaster verwerkt een `bestelling.postId` maar één keer, dus
     * na een TransportException mag dezelfde aanvraag met hetzelfde postId opnieuw.
     *
     * @param  Aanvraag|array<string, mixed>  $aanvraag  een array gaat ongewijzigd mee
     *
     * @throws KlicException
     */
    public function submit(#[SensitiveParameter] Aanvraag|array $aanvraag): IngediendeAanvraag
    {
        $response = $this->send(new SubmitAanvraag($aanvraag instanceof Aanvraag ? $aanvraag->toArray() : $aanvraag), 'aanvraag');
        $body     = $this->decode($response);

        if (202 !== $response->status()) {
            throw ApiException::fromResponse('aanvraag', $response->status(), $body);
        }

        if ( ! is_string($body['postId'] ?? null) || ! is_string($body['pollUrl'] ?? null)) {
            throw KlicException::unexpectedResponse('aanvraag', 'geen postId of pollUrl');
        }

        return new IngediendeAanvraag($body['postId'], $body['pollUrl']);
    }

    /**
     * Haalt het validatieresultaat op. Null: de aanvraag is (nog) niet bekend.
     *
     * @throws KlicException
     */
    public function resultaat(string $pollUrl): ?AanvraagResultaat
    {
        $body = $this->get(new GetResultaat($pollUrl), 'resultaat');

        return null === $body ? null : AanvraagResultaat::fromResponse($body);
    }

    /**
     * De nummers van een aangenomen aanvraag. Null: de aanvraag is (nog) niet bekend. Het Kadaster
     * bewaart dit antwoord in een cache: wacht meer dan een minuut tussen twee aanroepen.
     *
     * @throws KlicException
     */
    public function nummers(string $giAanvraagId): ?AanvraagNummers
    {
        $body = $this->get(new GetAanvraag($giAanvraagId), 'aanvraaggegevens');

        return null === $body ? null : AanvraagNummers::fromResponse($body);
    }

    /**
     * Haalt de leveringen van één aanvraag op. Null: de productie is nog niet gestart of het
     * id is onbekend. Lege lijst: de productie loopt.
     *
     * @return list<Levering>|null
     *
     * @throws KlicException
     */
    public function leveringen(string $giAanvraagId): ?array
    {
        $body = $this->get(new GetLeveringen($giAanvraagId), 'leveringen');

        if (null === $body) {
            return null;
        }

        if ( ! is_array($body['gebiedsinformatieLeveringen'] ?? null)) {
            throw KlicException::unexpectedResponse('leveringen', 'geen lijst met leveringen');
        }

        $leveringen = [];

        foreach ($body['gebiedsinformatieLeveringen'] as $item) {
            $leveringen[] = Levering::fromResponse($item);
        }

        return $leveringen;
    }

    /**
     * Downloadt de zip van een levering. Of het token nodig is staat niet in de documentatie:
     * eerst zonder, en alleen op de API-host na 401 of 403 nog één keer met. De stream leest
     * rechtstreeks van het Kadaster en is één keer te lezen. Stopt het Kadaster te vroeg, dan
     * gooit `read()` een RuntimeException of eindigt de stream gewoon: vergelijk met `getSize()`.
     *
     * @throws KlicException
     */
    public function downloadLevering(#[SensitiveParameter] string $giLeveringUrl): StreamInterface
    {
        $request  = new DownloadLevering($giLeveringUrl);
        $response = $this->send($request, 'download', withToken: false);

        if (in_array($response->status(), [401, 403], true) && KadasterUrl::API_HOST === KadasterUrl::host($giLeveringUrl)) {
            $response = $this->send($request, 'download');
        }

        try {
            if (200 !== $response->status()) {
                throw ApiException::fromResponse('download', $response->status(), $this->decode($response));
            }

            $zip   = $response->stream();
            $start = Utils::copyToString($zip, 2);
        } catch (KlicException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            throw TransportException::during('download', $e);
        }

        if ('PK' !== $start) {
            throw KlicException::unexpectedResponse('download', 'geen zipbestand');
        }

        $size = $response->header('Content-Length');

        return FnStream::decorate(new AppendStream([Utils::streamFor($start), $zip]), [
            'getSize' => static fn (): ?int => is_numeric($size) ? (int) $size : null,
        ]);
    }

    private function get(Request $request, string $operation): mixed
    {
        $response = $this->send($request, $operation);

        return match ($response->status()) {
            200     => $this->decode($response) ?? '',
            404     => null,
            default => throw ApiException::fromResponse($operation, $response->status(), $this->decode($response)),
        };
    }

    /**
     * Haalt het token vóór de Saloon-pijplijn op: een fout daarbinnen draagt de aanvraag in de trace.
     */
    private function send(#[SensitiveParameter] Request $request, string $operation, bool $withToken = true): Response
    {
        $connector = new KlicConnector(
            $this->environment(),
            (int) $this->config->get('download' === $operation ? 'klic.http.download_timeout' : 'klic.http.timeout'),
            $withToken ? new TokenAuthenticator($this->authenticator()->token()->accessToken()) : null,
        );

        try {
            return $connector->send($request);
        } catch (FatalRequestException $e) {
            throw TransportException::during($operation, $e);
        } catch (JsonException) {
            throw new KlicException('De aanvraag is niet als JSON te versturen; er is niets verstuurd.');
        }
    }

    private function decode(Response $response): mixed
    {
        return json_decode($response->body(), true);
    }

    private function environment(): Environment
    {
        return Environment::from((string) $this->config->get('klic.environment'));
    }
}
