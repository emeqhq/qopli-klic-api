<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Http\Request;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * GET /gebiedsinformatieleveringen?giAanvraagId= voor één aanvraag.
 */
final class GetLeveringen extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $giAanvraagId,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/gebiedsinformatieleveringen';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultQuery(): array
    {
        return [
            'giAanvraagId' => $this->giAanvraagId,
        ];
    }
}
