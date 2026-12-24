<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

/**
 * Id van één aangenomen aanvraag; `positienummer` onderscheidt de delen van een tracémelding.
 */
final readonly class GiAanvraagId
{
    public function __construct(
        public string $giAanvraagId,
        public ?string $positienummer,
    ) {
    }
}
