<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use Qopli\KlicApi\Auth\AuthorizationCodeRequest;
use Qopli\KlicApi\Auth\RefreshTokenRequest;
use Qopli\KlicApi\Data\Aanvraag;
use Qopli\KlicApi\Data\Adres;
use Qopli\KlicApi\Data\Contactpersoon;
use Qopli\KlicApi\Data\Levering;
use Qopli\KlicApi\Data\Partij;
use Qopli\KlicApi\Enums\AanvraagSoort;
use Qopli\KlicApi\Enums\Landcode;
use Qopli\KlicApi\Exceptions\ApiException;
use Qopli\KlicApi\Exceptions\AuthenticationException;
use Qopli\KlicApi\Exceptions\KlicException;
use Qopli\KlicApi\Exceptions\TransportException;
use Qopli\KlicApi\Http\Request\DownloadLevering;
use Qopli\KlicApi\Http\Request\GetAanvraag;
use Qopli\KlicApi\Http\Request\GetLeveringen;
use Qopli\KlicApi\Http\Request\GetResultaat;
use Qopli\KlicApi\Http\Request\SubmitAanvraag;
use Qopli\KlicApi\Klic;
use Qopli\KlicApi\Tests\Support\FakeCredentialResolver;
use Qopli\KlicApi\Tests\Support\RecordingTokenStore;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

const SECRET_FRAGMENTS = ['fake-client-s', 'fake-access-', 'fake-refresh-', 'fake-authoriz', '22222222-2222'];

function timeout(): MockResponse
{
    return MockResponse::make()->throw(fn (PendingRequest $request) => new FatalRequestException(
        new ConnectException('cURL error 28: Operation timed out for ' . $request->getUrl(), $request->createPsrRequest()),
        $request,
    ));
}

/**
 * Elke string die vanaf een waarde bereikbaar is, ook via private properties, `previous` en
 * trace-argumenten. Slaat Saloons mocks en PHPUnit zelf over: die bestaan alleen in tests.
 */
function reachableStrings(mixed $root): string
{
    $seen  = [];
    $found = [];
    $queue = [$root];

    while ([] !== $queue) {
        $value = array_pop($queue);

        if (is_string($value)) {
            $found[] = $value;
        } elseif (is_array($value)) {
            array_push($queue, ...array_values($value));
        } elseif (is_object($value) && ! $value instanceof Closure && 1 !== preg_match('/^(Saloon\\\\Http\\\\Faking|PHPUnit)\\\\/', $value::class) && ! isset($seen[spl_object_id($value)])) {
            $seen[spl_object_id($value)] = $value;
            array_push($queue, ...array_values((array) $value));
        }
    }

    return implode("\n", $found);
}

beforeEach(function (): void {
    ini_set('zend.exception_ignore_args', '0');
});

it('keeps secrets out of every exception', function (array $mocks, Closure $call): void {
    MockClient::global($mocks);
    $thrown = null;

    try {
        $call(klic(new RecordingTokenStore(storedToken('-1 second'))));
    } catch (Throwable $thrown) {
    }

    expect($thrown)->not->toBeNull();

    foreach (SECRET_FRAGMENTS as $fragment) {
        expect(str_contains((string) $thrown, $fragment))->toBeFalse("string form contains {$fragment}")
            ->and(str_contains(reachableStrings($thrown), $fragment))->toBeFalse("dump contains {$fragment}");
    }
})->with([
    'code exchange times out' => [
        fn () => [AuthorizationCodeRequest::class => timeout()],
        fn (Klic $klic) => $klic->exchangeAuthorizationCode(AUTH_CODE),
    ],
    'code refused with an echo' => [
        fn () => [AuthorizationCodeRequest::class => MockResponse::make(['error' => 'invalid_grant', 'error_description' => 'code ' . AUTH_CODE], 400)],
        fn (Klic $klic) => $klic->exchangeAuthorizationCode(AUTH_CODE),
    ],
    'token response truncated' => [
        fn () => [AuthorizationCodeRequest::class => MockResponse::make('{"access_token":"' . ACCESS_NEW)],
        fn (Klic $klic) => $klic->exchangeAuthorizationCode(AUTH_CODE),
    ],
    'refresh times out during a call' => [
        fn () => [RefreshTokenRequest::class => timeout()],
        fn (Klic $klic) => $klic->leveringen('gia-1'),
    ],
    'refresh refused with an echo' => [
        fn () => [RefreshTokenRequest::class => MockResponse::make(['error' => 'invalid_grant', 'error_description' => REFRESH_OLD], 400)],
        fn (Klic $klic) => $klic->leveringen('gia-1'),
    ],
    'call times out' => [
        fn () => [RefreshTokenRequest::class => MockResponse::make(tokenResponse()), GetLeveringen::class => timeout()],
        fn (Klic $klic) => $klic->leveringen('gia-1'),
    ],
    'call refused' => [
        fn () => [RefreshTokenRequest::class => MockResponse::make(tokenResponse()), GetLeveringen::class => MockResponse::make(['error' => 'invalid_token'], 401)],
        fn (Klic $klic) => $klic->leveringen('gia-1'),
    ],
    'unreadable levering' => [
        fn () => [
            RefreshTokenRequest::class => MockResponse::make(tokenResponse()),
            GetLeveringen::class       => MockResponse::make(['gebiedsinformatieLeveringen' => [['giAanvraagId' => 'gia-1', 'giLeveringUrl' => ZIP_URL]]]),
        ],
        fn (Klic $klic) => $klic->leveringen('gia-1'),
    ],
    'unreadable numbers' => [
        fn () => [
            RefreshTokenRequest::class => MockResponse::make(tokenResponse()),
            GetAanvraag::class         => MockResponse::make(['klicMeldnummer' => 17, 'aanvrager' => ['contactpersoon' => ['naam' => 'fake-access-in-answer']]]),
        ],
        fn (Klic $klic) => $klic->nummers('gia-1'),
    ],
    'unreadable netbeheerder' => [
        fn () => [
            RefreshTokenRequest::class => MockResponse::make(tokenResponse()),
            GetResultaat::class        => MockResponse::make(['postId' => 'post-1', 'status' => 'Aangenomen', 'belanghebbendeNetbeheerders' => [
                ['organisatieNaam' => 'X', 'belangen' => [['contactAanvraag' => ['naam' => 'fake-access-in-answer', 'telefoon' => 88]]]],
            ]]),
        ],
        fn (Klic $klic) => $klic->resultaat('https://service10.kadaster.nl/klic/poll/1'),
    ],
    'download times out' => [
        fn () => [DownloadLevering::class => timeout()],
        fn (Klic $klic) => $klic->downloadLevering(ZIP_URL),
    ],
    'download refused' => [
        fn () => [DownloadLevering::class => MockResponse::make('', 404)],
        fn (Klic $klic) => $klic->downloadLevering(ZIP_URL),
    ],
    'download url untrusted' => [
        fn () => [],
        fn (Klic $klic) => $klic->downloadLevering('http://evil.example/22222222-2222'),
    ],
]);

it('keeps the aanvraag out of the trace', function (array $mocks, bool $validUtf8, string $exception): void {
    MockClient::global($mocks);
    $thrown = null;

    try {
        klic(new RecordingTokenStore(storedToken('-1 second')))->submit([
            'bestelling'                 => ['postId' => 'post-1'],
            'gebiedsinformatieAanvragen' => [['omschrijvingWerkzaamheden' => $validUtf8 ? 'graven bij de achterdeur' : "graven bij caf\xE9", 'aanvrager' => ['contactpersoon' => ['email' => 'jan@example.test']]]],
        ]);
    } catch (Throwable $thrown) {
    }

    expect($thrown)->toBeInstanceOf($exception);

    foreach (['jan@example.test', 'graven bij', ...SECRET_FRAGMENTS] as $fragment) {
        expect(str_contains(reachableStrings($thrown->getTrace()), $fragment))->toBeFalse("trace contains {$fragment}");
    }
})->with([
    'refused with 422' => [
        fn () => [
            RefreshTokenRequest::class => MockResponse::make(tokenResponse()),
            SubmitAanvraag::class      => MockResponse::make(['validatiemeldingen' => [['gradatie' => 'ERROR', 'code' => 'COR9004', 'omschrijving' => 'Niet toegestaan voor jan@example.test']]], 422),
        ],
        true,
        ApiException::class,
    ],
    'refresh refused during submit' => [
        fn () => [RefreshTokenRequest::class => MockResponse::make(['error' => 'invalid_grant'], 400)],
        true,
        AuthenticationException::class,
    ],
    'aanvraag that is not valid UTF-8' => [
        fn () => [RefreshTokenRequest::class => MockResponse::make(tokenResponse()), SubmitAanvraag::class => MockResponse::make([], 202)],
        false,
        KlicException::class,
    ],
]);

it('keeps an Aanvraag object out of the trace', function (): void {
    MockClient::global([SubmitAanvraag::class => MockResponse::make(['validatiemeldingen' => [['code' => 'COR9004']]], 422)]);
    $adres  = new Adres(Landcode::NL, 'Geheimstraat', 1, 'Hoorn');
    $partij = new Partij('Bedrijf Jansen', new Contactpersoon('Jan', '06', 'jan@example.test'), $adres);
    $thrown = null;

    try {
        klic()->submit(new Aanvraag('post-1', AanvraagSoort::Calamiteitenmelding, 'Tuin Jansen', $partij, '1', $adres, []));
    } catch (Throwable $thrown) {
    }

    expect($thrown)->toBeInstanceOf(ApiException::class);

    foreach (['Jansen', 'jan@example.test', 'Geheimstraat'] as $fragment) {
        expect(str_contains(reachableStrings($thrown->getTrace()), $fragment))->toBeFalse("trace contains {$fragment}");
    }
});

it('names the network error of an unreachable partner', function (): void {
    MockClient::global([DownloadLevering::class => timeout()]);

    expect(fn () => klic()->downloadLevering(ZIP_URL))->toThrow(TransportException::class, 'cURL-fout 28');
});

it('keeps secrets out of dumps and json of the data objects', function (Closure $make): void {
    $object = $make();
    expect($object)->not->toBeInstanceOf(Closure::class);
    $dumped = (new CliDumper())->dump((new VarCloner())->cloneVar($object), true);
    $all    = print_r($object, true) . var_export($object, true) . json_encode($object) . $dumped . reachableStrings($object);

    foreach (SECRET_FRAGMENTS as $fragment) {
        expect(str_contains($all, $fragment))->toBeFalse("dump contains {$fragment}");
    }
})->with([
    'token'       => [fn () => storedToken()],
    'credentials' => [fn () => (new FakeCredentialResolver())->resolve()],
    'levering'    => [fn () => new Levering('gia-1', 1, false, null, true, ZIP_URL)],
]);
