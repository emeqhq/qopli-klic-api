<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Http;

use Qopli\KlicApi\Enums\Environment;
use Saloon\Contracts\Authenticator;
use Saloon\Http\Connector;

/**
 * Saloon-connector voor de KLIC B2B REST API. Volgt geen redirects: een redirect kan
 * de Bearer of de downloadlink naar een andere host brengen.
 */
class KlicConnector extends Connector
{
    public function __construct(
        private readonly Environment $environment,
        private readonly int $timeoutSeconds,
        ?Authenticator $authenticator = null,
    ) {
        $this->authenticator = $authenticator;
    }

    public function resolveBaseUrl(): string
    {
        return $this->environment->baseUrl();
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
            'timeout'         => $this->timeoutSeconds,
            'read_timeout'    => $this->timeoutSeconds,
            'allow_redirects' => false,
        ];
    }
}
