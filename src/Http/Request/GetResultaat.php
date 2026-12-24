<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Http\Request;

use Qopli\KlicApi\Exceptions\KlicException;
use Qopli\KlicApi\KadasterUrl;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * GET op de `pollUrl` uit het antwoord op een aanvraag. De Bearer gaat mee, dus alleen
 * de API-host is toegestaan.
 */
final class GetResultaat extends Request
{
    public ?bool $allowBaseUrlOverride = true;

    protected Method $method = Method::GET;

    /**
     * @throws KlicException
     */
    public function __construct(
        private readonly string $pollUrl,
    ) {
        if (KadasterUrl::API_HOST !== KadasterUrl::host($pollUrl)) {
            throw KlicException::untrustedUrl('pollUrl');
        }
    }

    public function resolveEndpoint(): string
    {
        return $this->pollUrl;
    }
}
