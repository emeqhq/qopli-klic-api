<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use SensitiveParameter;

/**
 * De aanvrager of de opdrachtgever.
 */
final readonly class Partij
{
    public function __construct(
        #[SensitiveParameter]
        public string $naam,
        #[SensitiveParameter]
        public Contactpersoon $contactpersoon,
        #[SensitiveParameter]
        public Adres $bezoekadres,
        public ?string $kvkNummer = null,
    ) {
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function toArray(): array
    {
        return Aanvraag::filled([
            'contactpersoon' => $this->contactpersoon->toArray(),
            'organisatie'    => Aanvraag::filled([
                'naam'        => [$this->naam],
                'kvkNummer'   => $this->kvkNummer,
                'bezoekAdres' => $this->bezoekadres->toArray(),
            ]),
        ]);
    }
}
