<?php

declare(strict_types=1);

use Illuminate\Contracts\Cache\Factory;
use Illuminate\Support\Facades\Cache;
use Qopli\KlicApi\Auth\AuthConnector;
use Qopli\KlicApi\Auth\OAuthAuthenticator;
use Qopli\KlicApi\Auth\RefreshTokenRequest;
use Qopli\KlicApi\Data\AccessToken;
use Qopli\KlicApi\Exceptions\AuthenticationException;
use Qopli\KlicApi\Http\Request\GetLeveringen;
use Qopli\KlicApi\Tests\Support\FakeCredentialResolver;
use Qopli\KlicApi\Tests\Support\RecordingTokenStore;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

function mockRefresh(?MockResponse $refresh = null): MockClient
{
    return MockClient::global([
        RefreshTokenRequest::class => $refresh ?? MockResponse::make(tokenResponse()),
        GetLeveringen::class       => MockResponse::make(['gebiedsinformatieLeveringen' => []]),
    ]);
}

function bearerSent(MockClient $mock): ?string
{
    return $mock->getLastPendingRequest()->headers()->get('Authorization');
}

it('uses a valid stored token without refreshing', function (): void {
    $mock  = mockRefresh();
    $store = new RecordingTokenStore(storedToken());
    klic($store)->leveringen('gia-1');

    expect(bearerSent($mock))->toBe('Bearer ' . ACCESS_OLD)
        ->and($store->puts)->toBe([]);
    $mock->assertNotSent(RefreshTokenRequest::class);
});

it('refreshes before expiry with the documented form body and stores the rotated bundle', function (): void {
    $mock  = mockRefresh();
    $store = new RecordingTokenStore(storedToken('+299 seconds'));
    klic($store)->leveringen('gia-1');

    expect(bearerSent($mock))->toBe('Bearer ' . ACCESS_NEW)
        ->and($store->puts)->toHaveCount(1)
        ->and($store->puts[0]->refreshToken())->toBe(REFRESH_NEW);

    $mock->assertSent(fn ($request, $response) => $request instanceof RefreshTokenRequest
        && 'https://authorization.kadaster.nl/auth/oauth/v2/token' === $response->getPendingRequest()->getUrl()
        && [
            'client_id'     => 'cid-fake',
            'client_secret' => CLIENT_SECRET,
            'grant_type'    => 'refresh_token',
            'refresh_token' => REFRESH_OLD,
        ] === $response->getPendingRequest()->body()->all());
});

it('keeps the old refresh token when the response carries none', function (): void {
    mockRefresh(MockResponse::make(['access_token' => ACCESS_NEW, 'expires_in' => 3600]));
    $store = new RecordingTokenStore(storedToken('-1 second'));
    klic($store)->leveringen('gia-1');

    expect($store->puts[0]->accessToken())->toBe(ACCESS_NEW)
        ->and($store->puts[0]->refreshToken())->toBe(REFRESH_OLD);
});

it('forces a refresh of a token that is still valid', function (): void {
    mockRefresh();
    $store = new RecordingTokenStore(storedToken());

    expect(klic($store)->authenticator()->forceRefresh()->accessToken())->toBe(ACCESS_NEW)
        ->and($store->puts)->toHaveCount(1);
});

it('takes over the bundle a parallel process stored under the lock', function (bool $force): void {
    $mock   = mockRefresh();
    $winner = new AccessToken('fake-access-winner', REFRESH_OLD, new DateTimeImmutable('+1 hour'));
    $store  = new RecordingTokenStore(onGet: fn (int $gets) => 1 === $gets ? storedToken('-1 second') : $winner);
    $klic   = klic($store);

    $force ? $klic->authenticator()->forceRefresh() : $klic->leveringen('gia-1');

    expect($store->puts)->toBe([]);
    $mock->assertNotSent(RefreshTokenRequest::class);
})->with(['on expiry' => false, 'forced' => true]);

it('asks for a new login only when the refresh token is refused', function (int $status, array|string $body, bool $reconsent): void {
    mockRefresh(MockResponse::make($body, $status));
    $store = new RecordingTokenStore(storedToken('-1 second'));

    try {
        klic($store)->leveringen('gia-1');
        $this->fail('expected AuthenticationException');
    } catch (AuthenticationException $e) {
        expect($e->requiresReconsent)->toBe($reconsent)
            ->and($e->status)->toBe($status)
            ->and($store->puts)->toBe([]);
    }

    expect(Cache::lock('klic_refresh_' . (new FakeCredentialResolver())->resolve()->fingerprint(), 1)->get())->toBeTrue();
})->with([
    'refused'     => [400, ['error' => 'invalid_grant'], true],
    'unavailable' => [503, 'Service is niet beschikbaar.', false],
]);

it('asks for a login when no token is stored', function (): void {
    expect(fn () => klic(new RecordingTokenStore())->leveringen('gia-1'))->toThrow(AuthenticationException::class, 'Geen opgeslagen');
});

it('locks per connection', function (string $connectionRef, bool $blocked): void {
    mockRefresh();
    $credentials = (new FakeCredentialResolver())->resolve();
    $store       = new RecordingTokenStore(storedToken('-1 second'));
    Cache::lock('klic_refresh_' . hash('sha256', 'cid-fake|' . $connectionRef), 60)->get();

    $authenticator = new OAuthAuthenticator($credentials, $store, new AuthConnector(), app(Factory::class), lockWaitSeconds: 0);

    $blocked
        ? expect(fn () => $authenticator->forceRefresh())->toThrow(AuthenticationException::class, 'refresh-lock')
        : expect($authenticator->forceRefresh()->accessToken())->toBe(ACCESS_NEW);
})->with(['same connection' => ['conn-1', true], 'other connection' => ['conn-2', false]]);

it('gives up on the token endpoint before the lock expires', function (): void {
    expect((new AuthConnector())->config()->get('timeout'))->toBeLessThan(OAuthAuthenticator::LOCK_TTL_SECONDS);
});
