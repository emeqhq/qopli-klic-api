<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Http\Request;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * GET /gebiedsinformatieAanvragen/{giAanvraagId}. Het antwoord herhaalt de hele aanvraag, met
 * persoonsgegevens.
 */
final class GetAanvraag extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $giAanvraagId,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/gebiedsinformatieAanvragen/' . rawurlencode($this->giAanvraagId);
    }
}
