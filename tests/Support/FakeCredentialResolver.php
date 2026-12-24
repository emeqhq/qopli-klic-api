<?php

declare(strict_types=1);

namespace Emeq\KlicApi\Tests\Support;

use Emeq\KlicApi\Contracts\KlicCredentialResolver;
use Emeq\KlicApi\Data\KlicCredentials;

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
