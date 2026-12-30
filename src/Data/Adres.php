<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use Qopli\KlicApi\Enums\Landcode;
use SensitiveParameter;

/**
 * Een adres. `bagId` is bij een bezoekadres de nummeraanduiding en bij de werklocatie het
 * adresseerbaar object. Een buitenlands adres heeft er geen.
 */
final readonly class Adres
{
    public function __construct(
        public Landcode $land,
        #[SensitiveParameter]
        public string $straat,
        #[SensitiveParameter]
        public int $huisnummer,
        #[SensitiveParameter]
        public string $woonplaats,
        #[SensitiveParameter]
        public ?string $postcode = null,
        #[SensitiveParameter]
        public ?string $bagId = null,
        #[SensitiveParameter]
        public ?string $huisletter = null,
        #[SensitiveParameter]
        public ?string $toevoeging = null,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return Aanvraag::filled([
            'BAGid'                => $this->bagId,
            'openbareRuimteNaam'   => $this->straat,
            'huisnummer'           => (string) $this->huisnummer,
            'huisletter'           => $this->huisletter,
            'huisnummertoevoeging' => $this->toevoeging,
            'woonplaatsNaam'       => $this->woonplaats,
            'postcode'             => $this->postcode,
            'landcode'             => 'http://publications.europa.eu/resource/authority/country/' . $this->land->value,
        ]);
    }
}
