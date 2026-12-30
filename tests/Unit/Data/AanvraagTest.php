<?php

declare(strict_types=1);

use Qopli\KlicApi\Data\Aanvraag;
use Qopli\KlicApi\Data\Adres;
use Qopli\KlicApi\Data\Contactpersoon;
use Qopli\KlicApi\Data\Partij;
use Qopli\KlicApi\Enums\AanvraagSoort;
use Qopli\KlicApi\Enums\Landcode;
use Qopli\KlicApi\Enums\SoortWerkzaamheden;
use Qopli\KlicApi\Http\Request\SubmitAanvraag;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

const NLD  = 'http://publications.europa.eu/resource/authority/country/NLD';
const IMKL = 'http://definities.geostandaarden.nl/imkl2015/id/waarde/';
const RING = [[133210, 518082], [133180.123, 518058], [133188, 518023], [133210, 518082]];

function aanvraag(AanvraagSoort $soort, mixed ...$fields): Aanvraag
{
    return new Aanvraag(...[
        'postId'        => 'post-1',
        'soort'         => $soort,
        'referentie'    => 'Project ABC',
        'aanvrager'     => new Partij('G. Raver en Co. B.V.', new Contactpersoon('Gert Raver', '(088) 123 45 67', 'e.mail@adres.nl'), new Adres(Landcode::NL, 'Laan van Westenenk', 701, 'Apeldoorn', '7334DP', '0200200000075716'), '12312312'),
        'relatienummer' => '123456',
        'locatie'       => new Adres(Landcode::NL, 'Tweeboomlaan', 140, 'Hoorn', '1624EH', '0405010000592591', 'A', 'bis'),
        'gebied'        => RING,
        ...$fields,
    ]);
}

it('writes the documented body', function (): void {
    $polygoon = ['type' => 'Polygon', 'crs' => ['type' => 'name', 'properties' => ['name' => 'EPSG:28992']], 'coordinates' => [RING]];
    $aanvraag = aanvraag(
        AanvraagSoort::Graafmelding,
        soortWerkzaamheden: [SoortWerkzaamheden::Diepploegen],
        omschrijvingWerkzaamheden: 'Sleuf langs de gevel',
        locatieOmschrijving: 'achter op het weiland',
        extraContact: new Contactpersoon('Piet Graver', null, 'ander.email@adres.nl'),
        opdrachtgever: new Partij('Klant BV', new Contactpersoon('Kees Klant', '09 123', 'kees@example.test'), new Adres(Landcode::BE, 'Kerkstraat', 5, 'Gent')),
        startDatum: '2027-02-02',
        eindDatum: '2027-02-05',
        informatiegebied: RING,
        factuurReferentie: 'Factuur 1',
        factuurInkoopnummer: 'Afdeling XYZ',
    );

    expect($aanvraag->toArray())->toEqual([
        'bestelling'                 => ['postId' => 'post-1', 'factuurReferentie' => 'Factuur 1', 'factuurInkoopnummer' => 'Afdeling XYZ'],
        'gebiedsinformatieAanvragen' => [[
            'aanvrager' => [
                'contactpersoon' => ['naam' => 'Gert Raver', 'telefoon' => '(088) 123 45 67', 'email' => 'e.mail@adres.nl'],
                'extraContact'   => ['naam' => 'Piet Graver', 'email' => 'ander.email@adres.nl'],
                'organisatie'    => [
                    'naam'          => ['G. Raver en Co. B.V.'],
                    'kvkNummer'     => '12312312',
                    'bezoekAdres'   => ['BAGid' => '0200200000075716', 'openbareRuimteNaam' => 'Laan van Westenenk', 'huisnummer' => '701', 'woonplaatsNaam' => 'Apeldoorn', 'postcode' => '7334DP', 'landcode' => NLD],
                    'relatienummer' => '0000123456',
                ],
            ],
            'referentie'    => 'Project ABC',
            'opdrachtgever' => [
                'contactpersoon' => ['naam' => 'Kees Klant', 'telefoon' => '09 123', 'email' => 'kees@example.test'],
                'organisatie'    => [
                    'naam'        => ['Klant BV'],
                    'bezoekAdres' => ['openbareRuimteNaam' => 'Kerkstraat', 'huisnummer' => '5', 'woonplaatsNaam' => 'Gent', 'landcode' => 'http://publications.europa.eu/resource/authority/country/BEL'],
                ],
            ],
            'aanvraagSoort'             => IMKL . 'AanvraagSoortValue/graafmelding',
            'soortWerkzaamheden'        => [IMKL . 'SoortWerkzaamhedenValue/diepploegen'],
            'omschrijvingWerkzaamheden' => 'Sleuf langs de gevel',
            'locatieWerkzaamheden'      => ['BAGid' => '0405010000592591', 'openbareRuimteNaam' => 'Tweeboomlaan', 'huisnummer' => '140', 'huisletter' => 'A', 'huisnummertoevoeging' => 'bis', 'woonplaatsNaam' => 'Hoorn', 'postcode' => '1624EH', 'landcode' => NLD],
            'locatieOmschrijving'       => 'achter op het weiland',
            'startDatum'                => '2027-02-02',
            'eindDatum'                 => '2027-02-05',
            'graafPolygoon'             => $polygoon,
            'informatiePolygoon'        => $polygoon,
        ]],
    ]);
});

it('leaves out empty fields and names the area after the kind', function (AanvraagSoort $soort, string $gebied): void {
    expect(array_keys(aanvraag($soort)->toArray()['gebiedsinformatieAanvragen'][0]))
        ->toEqualCanonicalizing(['aanvrager', 'referentie', 'aanvraagSoort', 'locatieWerkzaamheden', $gebied]);
})->with([
    'orientation' => [AanvraagSoort::Orientatieverzoek, 'orientatiePolygoon'],
    'emergency'   => [AanvraagSoort::Calamiteitenmelding, 'graafPolygoon'],
]);

it('submits an Aanvraag as its body', function (): void {
    $mock     = MockClient::global([SubmitAanvraag::class => MockResponse::make(['postId' => 'post-1', 'pollUrl' => POLL_URL], 202)]);
    $aanvraag = aanvraag(AanvraagSoort::Calamiteitenmelding);

    klic()->submit($aanvraag);

    expect($mock->getLastPendingRequest()->body()->all())->toBe($aanvraag->toArray());
});
