<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Auth;

use DateTimeImmutable;
use Qopli\KlicApi\Data\AccessToken;
use Qopli\KlicApi\Data\KlicCredentials;
use Qopli\KlicApi\Exceptions\AuthenticationException;
use Qopli\KlicApi\Exceptions\TransportException;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use SensitiveParameter;

/**
 * Saloon-connector voor het token-endpoint van het Kadaster. Volgt geen redirects:
 * de body draagt de client_secret.
 */
class AuthConnector extends Connector
{
    public const BASE_URL = 'https://authorization.kadaster.nl/auth/oauth/v2';

    public function resolveBaseUrl(): string
    {
        return self::BASE_URL;
    }

    /**
     * @throws AuthenticationException|TransportException
     */
    public function exchangeCode(KlicCredentials $credentials, #[SensitiveParameter] string $code): AccessToken
    {
        return $this->requestToken(new AuthorizationCodeRequest($credentials, $code), 'authorization_code');
    }

    /**
     * @throws AuthenticationException|TransportException
     */
    public function refresh(KlicCredentials $credentials, AccessToken $token): AccessToken
    {
        return $this->requestToken(new RefreshTokenRequest($credentials, $token->refreshToken()), 'refresh_token', $token->refreshToken());
    }

    protected function defaultHeaders(): array
    {
        return [
            'Accept' => 'application/json',
        ];
    }

    protected function defaultConfig(): array
    {
        return [
            'timeout'         => 10,
            'allow_redirects' => false,
        ];
    }

    private function requestToken(
        #[SensitiveParameter]
        Request $request,
        string $grant,
        #[SensitiveParameter]
        ?string $currentRefreshToken = null,
    ): AccessToken {
        try {
            $response = $this->send($request);
        } catch (FatalRequestException $e) {
            throw TransportException::during($grant, $e);
        }

        $body = json_decode($response->body(), true);

        if (200 !== $response->status()) {
            $error = is_array($body) && is_string($body['error'] ?? null) ? $body['error'] : null;

            throw AuthenticationException::refused($grant, $response->status(), $error);
        }

        $accessToken  = $body['access_token'] ?? null;
        $refreshToken = ($body['refresh_token'] ?? '') ?: $currentRefreshToken;
        $expiresIn    = $body['expires_in'] ?? null;

        if ( ! is_string($accessToken) || '' === $accessToken || ! is_string($refreshToken) || ! is_numeric($expiresIn)) {
            throw AuthenticationException::incompleteTokenResponse($grant);
        }

        return new AccessToken(
            accessToken: $accessToken,
            refreshToken: $refreshToken,
            expiresAt: new DateTimeImmutable('+' . (int) $expiresIn . ' seconds'),
            scope: is_string($body['scope'] ?? null) ? $body['scope'] : null,
        );
    }
}
