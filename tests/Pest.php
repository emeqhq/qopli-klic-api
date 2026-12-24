<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Qopli\KlicApi\Contracts\KlicCredentialResolver;
use Qopli\KlicApi\Contracts\TokenStore;
use Qopli\KlicApi\Data\AccessToken;
use Qopli\KlicApi\Klic;
use Qopli\KlicApi\Tests\Support\FakeCredentialResolver;
use Qopli\KlicApi\Tests\Support\RecordingTokenStore;
use Qopli\KlicApi\Tests\TestCase;
use Saloon\Http\Faking\MockClient;

const CLIENT_SECRET = 'fake-client-secret';
const ACCESS_OLD    = 'fake-access-old';
const ACCESS_NEW    = 'fake-access-new';
const REFRESH_OLD   = 'fake-refresh-old';
const REFRESH_NEW   = 'fake-refresh-new';
const AUTH_CODE     = 'fake-authorization-code';
const TEST_BASE     = 'https://service10.kadaster.nl/klic/ntd/aanvragen/v1';
const POLL_URL      = TEST_BASE . '/gebiedsinformatieaanvragen/11111111-1111-4111-8111-111111111111/resultaat';
const ZIP_URL       = 'https://service10.kadaster.nl/gds2/download/public/22222222-2222-4222-8222-222222222222';

uses(TestCase::class)
    ->beforeEach(function (): void {
        MockClient::destroyGlobal();
        Cache::flush();
    })
    ->in(__DIR__);

function storedToken(string $expiry = '+1 hour'): AccessToken
{
    return new AccessToken(ACCESS_OLD, REFRESH_OLD, new DateTimeImmutable($expiry));
}

function klic(?RecordingTokenStore $store = null): Klic
{
    app()->bind(KlicCredentialResolver::class, FakeCredentialResolver::class);
    app()->instance(TokenStore::class, $store ?? new RecordingTokenStore(storedToken()));

    return app(Klic::class);
}

/**
 * @return array<string, string|int>
 */
function tokenResponse(): array
{
    return [
        'access_token'  => ACCESS_NEW,
        'token_type'    => 'Bearer',
        'expires_in'    => 3600,
        'refresh_token' => REFRESH_NEW,
        'scope'         => 'klic.eto.b2baanvraag',
    ];
}
