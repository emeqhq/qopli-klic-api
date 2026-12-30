<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use Qopli\KlicApi\Enums\AanvraagSoort;
use Qopli\KlicApi\Enums\SoortWerkzaamheden;
use SensitiveParameter;

/**
 * Een bestelling met één aanvraag, volgens GIA-POST-API v0.89. Een leeg optioneel veld gaat niet
 * mee. De SDK controleert de inhoud niet. Voor `positienummer`, `huisaansluitingAdressen`,
 * `voorbereidingCoordinatieCivieleWerken`, `voorbereidingMedegebruikFysiekeInfrastructuur` en
 * `testParameters` neemt `Klic::submit()` de body als array.
 */
final readonly class Aanvraag
{
    private const WAARDELIJSTEN = 'http://definities.geostandaarden.nl/imkl2015/id/waarde/';

    /**
     * @param  string  $relatienummer  het klantnummer bij het Kadaster, hoogstens 10 cijfers
     * @param  list<array{int|float, int|float}>  $gebied  gesloten ring van [x, y] in RD (EPSG:28992)
     * @param  list<SoortWerkzaamheden>  $soortWerkzaamheden
     * @param  list<array{int|float, int|float}>|null  $informatiegebied
     */
    public function __construct(
        public string $postId,
        public AanvraagSoort $soort,
        #[SensitiveParameter]
        public string $referentie,
        #[SensitiveParameter]
        public Partij $aanvrager,
        public string $relatienummer,
        #[SensitiveParameter]
        public Adres $locatie,
        #[SensitiveParameter]
        public array $gebied,
        public array $soortWerkzaamheden = [],
        #[SensitiveParameter]
        public ?string $omschrijvingWerkzaamheden = null,
        #[SensitiveParameter]
        public ?string $locatieOmschrijving = null,
        #[SensitiveParameter]
        public ?Contactpersoon $extraContact = null,
        #[SensitiveParameter]
        public ?Partij $opdrachtgever = null,
        public ?string $startDatum = null,
        public ?string $eindDatum = null,
        #[SensitiveParameter]
        public ?array $informatiegebied = null,
        #[SensitiveParameter]
        public ?string $factuurReferentie = null,
        #[SensitiveParameter]
        public ?string $factuurInkoopnummer = null,
    ) {
    }

    /**
     * @internal
     *
     * @template T
     *
     * @param  array<string, T>  $fields
     * @return array<string, T>
     */
    public static function filled(#[SensitiveParameter] array $fields): array
    {
        return array_filter($fields, static fn (mixed $value): bool => ! in_array($value, [null, '', []], true));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $aanvrager = $this->aanvrager->toArray();

        return [
            'bestelling' => self::filled([
                'postId'              => $this->postId,
                'factuurReferentie'   => $this->factuurReferentie,
                'factuurInkoopnummer' => $this->factuurInkoopnummer,
            ]),
            'gebiedsinformatieAanvragen' => [self::filled([
                'aanvrager' => self::filled([
                    'contactpersoon' => $aanvrager['contactpersoon'] ?? null,
                    'extraContact'   => $this->extraContact?->toArray(),
                    'organisatie'    => [
                        ...$aanvrager['organisatie'] ?? [],
                        'relatienummer' => '' === $this->relatienummer ? '' : mb_str_pad($this->relatienummer, 10, '0', STR_PAD_LEFT),
                    ],
                ]),
                'referentie'                                                                               => $this->referentie,
                'opdrachtgever'                                                                            => $this->opdrachtgever?->toArray(),
                'aanvraagSoort'                                                                            => self::WAARDELIJSTEN . 'AanvraagSoortValue/' . $this->soort->value,
                'soortWerkzaamheden'                                                                       => array_map(static fn (SoortWerkzaamheden $soort): string => self::WAARDELIJSTEN . 'SoortWerkzaamhedenValue/' . $soort->value, $this->soortWerkzaamheden),
                'omschrijvingWerkzaamheden'                                                                => $this->omschrijvingWerkzaamheden,
                'locatieWerkzaamheden'                                                                     => $this->locatie->toArray(),
                'locatieOmschrijving'                                                                      => $this->locatieOmschrijving,
                'startDatum'                                                                               => $this->startDatum,
                'eindDatum'                                                                                => $this->eindDatum,
                AanvraagSoort::Orientatieverzoek === $this->soort ? 'orientatiePolygoon' : 'graafPolygoon' => self::polygoon($this->gebied),
                'informatiePolygoon'                                                                       => null === $this->informatiegebied ? null : self::polygoon($this->informatiegebied),
            ])],
        ];
    }

    /**
     * @param  list<array{int|float, int|float}>  $ring
     * @return array<string, mixed>
     */
    private static function polygoon(array $ring): array
    {
        return [
            'type'        => 'Polygon',
            'crs'         => ['type' => 'name', 'properties' => ['name' => 'EPSG:28992']],
            'coordinates' => [$ring],
        ];
    }
}
