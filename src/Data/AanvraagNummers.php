<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use Qopli\KlicApi\Exceptions\KlicException;
use SensitiveParameter;

/**
 * De nummers die het Kadaster aan een aanvraag geeft. Ze zijn er pas als de productie loopt.
 */
final readonly class AanvraagNummers
{
    public function __construct(
        public ?string $klicMeldnummer,
        public ?string $ordernummer,
    ) {
    }

    /**
     * Het antwoord herhaalt de hele aanvraag. Alleen de nummers worden gelezen.
     *
     * @throws KlicException
     */
    public static function fromResponse(#[SensitiveParameter] mixed $body): self
    {
        if ( ! is_array($body)) {
            throw KlicException::unexpectedResponse('aanvraaggegevens', 'geen object');
        }

        return new self(
            klicMeldnummer: ResponseField::text($body['klicMeldnummer'] ?? null, 'klicMeldnummer'),
            ordernummer: ResponseField::text($body['ordernummer'] ?? null, 'ordernummer'),
        );
    }
}
