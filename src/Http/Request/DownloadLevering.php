<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Http\Request;

use Qopli\KlicApi\Exceptions\KlicException;
use Qopli\KlicApi\KadasterUrl;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use SensitiveParameter;

/**
 * GET op de `giLeveringUrl`: het zipbestand van een levering.
 */
final class DownloadLevering extends Request
{
    public ?bool $allowBaseUrlOverride = true;

    protected Method $method = Method::GET;

    /**
     * @throws KlicException
     */
    public function __construct(
        #[SensitiveParameter]
        private readonly string $giLeveringUrl,
    ) {
        if (null === KadasterUrl::host($giLeveringUrl)) {
            throw KlicException::untrustedUrl('giLeveringUrl');
        }
    }

    public function resolveEndpoint(): string
    {
        return $this->giLeveringUrl;
    }

    protected function defaultHeaders(): array
    {
        return [
            'Accept' => '*/*',
        ];
    }

    /** Zonder `stream` zet Guzzle een groot bestand eerst in een tijdelijk bestand op schijf. */
    protected function defaultConfig(): array
    {
        return [
            'stream' => true,
        ];
    }
}
