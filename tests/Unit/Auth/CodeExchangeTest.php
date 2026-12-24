<?php

declare(strict_types=1);

use Qopli\KlicApi\Auth\AuthorizationCodeRequest;
use Qopli\KlicApi\Exceptions\AuthenticationException;
use Qopli\KlicApi\Tests\Support\RecordingTokenStore;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('exchanges the code with the documented form body', function (): void {
    $mock  = MockClient::global([AuthorizationCodeRequest::class => MockResponse::make(tokenResponse())]);
    $store = new RecordingTokenStore();
    $token = klic($store)->exchangeAuthorizationCode(AUTH_CODE);

    $sent = $mock->getLastPendingRequest();

    expect($sent->getUrl())->toBe('https://authorization.kadaster.nl/auth/oauth/v2/token')
        ->and($sent->getMethod()->value)->toBe('POST')
        ->and($sent->body()->all())->toEqualCanonicalizing([
            'client_id'     => 'cid-fake',
            'client_secret' => CLIENT_SECRET,
            'grant_type'    => 'authorization_code',
            'code'          => AUTH_CODE,
            'redirect_uri'  => 'https://hub.example.test/v1/oauth/klic/callback',
        ])
        ->and($sent->headers()->get('Content-Type'))->toBe('application/x-www-form-urlencoded')
        ->and($token->accessToken())->toBe(ACCESS_NEW)
        ->and($token->refreshToken())->toBe(REFRESH_NEW)
        ->and($token->scope)->toBe('klic.eto.b2baanvraag')
        ->and($token->isExpired(3500))->toBeFalse()
        ->and($token->isExpired(3700))->toBeTrue()
        ->and($store->puts)->toBe([]);
});

it('does not follow a redirect with the client secret in the body', function (): void {
    $mock = MockClient::global([AuthorizationCodeRequest::class => MockResponse::make('', 307, ['Location' => 'https://evil.example/'])]);

    expect(fn () => klic()->exchangeAuthorizationCode(AUTH_CODE))->toThrow(AuthenticationException::class, 'HTTP 307')
        ->and($mock->getLastPendingRequest()->config()->get('allow_redirects'))->toBeFalse();
});

it('reports a refused code as a login error, not as a broken connection', function (): void {
    MockClient::global([AuthorizationCodeRequest::class => MockResponse::make(['error' => 'invalid_grant', 'error_description' => 'x'], 400)]);

    try {
        klic()->exchangeAuthorizationCode(AUTH_CODE);
        $this->fail('expected AuthenticationException');
    } catch (AuthenticationException $e) {
        expect($e->status)->toBe(400)
            ->and($e->error)->toBe('invalid_grant')
            ->and($e->requiresReconsent)->toBeFalse()
            ->and($e->getMessage())->toContain('invalid_grant');
    }
});

it('refuses a token response without the required fields', function (array|string $body): void {
    MockClient::global([AuthorizationCodeRequest::class => MockResponse::make($body)]);

    expect(fn () => klic()->exchangeAuthorizationCode(AUTH_CODE))->toThrow(AuthenticationException::class, 'onvolledige token-respons');
})->with([
    'no access token'  => [['refresh_token' => REFRESH_NEW, 'expires_in' => 3600]],
    'no refresh token' => [['access_token' => ACCESS_NEW, 'expires_in' => 3600]],
    'no expiry'        => [['access_token' => ACCESS_NEW, 'refresh_token' => REFRESH_NEW]],
    'truncated json'   => ['{"access_token":"' . ACCESS_NEW],
]);
