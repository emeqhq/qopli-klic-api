<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Tests\Support;

use Qopli\KlicApi\Contracts\KlicCredentialResolver;
use Qopli\KlicApi\Data\KlicCredentials;

final class FakeCredentialResolver implements KlicCredentialResolver
{
    public function resolve(): KlicCredentials
    {
        return new KlicCredentials(
            clientId: 'cid-fake',
            clientSecret: CLIENT_SECRET,
            redirectUri: 'https://hub.example.test/v1/oauth/klic/callback',
            connectionRef: 'conn-1',
        );
    }
}
