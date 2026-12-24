<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use Qopli\KlicApi\Exceptions\KlicException;
use SensitiveParameter;

/**
 * Melding van het Kadaster. `gradatie` is ERROR of WARNING. `omschrijving` kan
 * persoonsgegevens uit de aanvraag herhalen en hoort niet in logs.
 */
final readonly class Validatiemelding
{
    public function __construct(
        public string $code,
        #[SensitiveParameter]
        public string $omschrijving,
        public ?string $gradatie = null,
        public ?string $jsonPointer = null,
    ) {
    }

    /**
     * De meldingen uit een antwoord. De Excel-specificatie schrijft `validatiemeldingen`,
     * de Swagger van de POST `Validatiemeldingen`.
     *
     * @return list<self>
     *
     * @throws KlicException
     */
    public static function listFrom(#[SensitiveParameter] mixed $body): array
    {
        $meldingen = [];

        foreach (ResponseField::objects($body['validatiemeldingen'] ?? $body['Validatiemeldingen'] ?? null, 'validatiemeldingen') as $item) {
            $meldingen[] = new self(
                code: ResponseField::text($item['code'] ?? null, 'code') ?? '',
                omschrijving: ResponseField::text($item['omschrijving'] ?? null, 'omschrijving') ?? '',
                gradatie: ResponseField::text($item['gradatie'] ?? null, 'gradatie'),
                jsonPointer: ResponseField::text($item['jsonPointer'] ?? null, 'jsonPointer'),
            );
        }

        return $meldingen;
    }
}
