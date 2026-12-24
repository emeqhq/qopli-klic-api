<?php

declare(strict_types=1);

namespace Emeq\KlicApi\Contracts;

use Emeq\KlicApi\Data\KlicCredentials;

/**
 * Levert de KlicCredentials voor de huidige request/job/command. De host
 * implementeert dit en bindt het in de container.
 */
interface KlicCredentialResolver
{
    public function resolve(): KlicCredentials;
}
