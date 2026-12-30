<?php

declare(strict_types=1);

use Qopli\KlicApi\Data\Belang;
use Qopli\KlicApi\Data\Contactpersoon;
use Qopli\KlicApi\Data\Netbeheerder;
use Qopli\KlicApi\Enums\AanvraagStatus;
use Qopli\KlicApi\Exceptions\ApiException;
use Qopli\KlicApi\Exceptions\KlicException;
use Qopli\KlicApi\Http\Request\GetResultaat;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

/**
 * @param  array<string, mixed>|string  $body
 */
function mockResultaat(array|string $body, int $status = 200): MockClient
{
    return MockClient::global([GetResultaat::class => MockResponse::make($body, $status)]);
}

it('polls the given url with the token', function (): void {
    $mock      = mockResultaat(['postId' => 'post-1', 'status' => 'Nieuw']);
    $resultaat = klic()->resultaat(POLL_URL);
    $sent      = $mock->getLastPendingRequest();

    expect($sent->getUrl())->toBe(POLL_URL)
        ->and($sent->getMethod()->value)->toBe('GET')
        ->and($sent->headers()->get('Authorization'))->toBe('Bearer ' . ACCESS_OLD)
        ->and($resultaat?->status)->toBe(AanvraagStatus::Nieuw)
        ->and($resultaat?->isRejected())->toBeFalse();
});

it('returns the giAanvraagIds and warnings of an accepted aanvraag', function (): void {
    mockResultaat([
        'postId'             => 'post-1',
        'status'             => 'Aangenomen',
        'giAanvraagIds'      => [['positienummer' => '0000000010', 'giAanvraagId' => 'gia-1']],
        'validatiemeldingen' => [['gradatie' => 'WARNING', 'code' => 'WAR0001', 'omschrijving' => 'Overlapt een veiligheidsgebied.', 'jsonPointer' => '/gebiedsinformatieAanvragen/0']],
    ]);
    $resultaat = klic()->resultaat(POLL_URL);

    expect($resultaat?->status)->toBe(AanvraagStatus::Aangenomen)
        ->and($resultaat->isRejected())->toBeFalse()
        ->and($resultaat->postId)->toBe('post-1')
        ->and($resultaat->giAanvraagIds[0]->giAanvraagId)->toBe('gia-1')
        ->and($resultaat->giAanvraagIds[0]->positienummer)->toBe('0000000010')
        ->and($resultaat->validatiemeldingen[0]->gradatie)->toBe('WARNING')
        ->and($resultaat->validatiemeldingen[0]->jsonPointer)->toBe('/gebiedsinformatieAanvragen/0');
});

it('marks a refusal inside HTTP 200 as rejected with its messages', function (string $status, AanvraagStatus $expected): void {
    mockResultaat([
        'postId'             => 'post-1',
        'status'             => $status,
        'validatiemeldingen' => [
            ['gradatie' => 'ERROR', 'code' => 'COR0112', 'omschrijving' => 'Ongeldig e-mailadres.', 'jsonPointer' => '/gebiedsinformatieAanvragen/0/aanvrager/contactpersoon/email'],
            ['gradatie' => 'ERROR', 'code' => 'COR9002', 'omschrijving' => 'Service is niet beschikbaar.'],
        ],
    ]);
    $resultaat = klic()->resultaat(POLL_URL);

    expect($resultaat?->status)->toBe($expected)
        ->and($resultaat->isRejected())->toBeTrue()
        ->and($resultaat->giAanvraagIds)->toBe([])
        ->and($resultaat->validatiemeldingen)->toHaveCount(2)
        ->and($resultaat->validatiemeldingen[0]->code)->toBe('COR0112')
        ->and($resultaat->validatiemeldingen[1]->jsonPointer)->toBeNull();
})->with([
    ['Afgewezen', AanvraagStatus::Afgewezen],
    ['Mislukt', AanvraagStatus::Mislukt],
]);

it('returns null while the aanvraag is not known yet', function (): void {
    mockResultaat('', 404);

    expect(klic()->resultaat(POLL_URL))->toBeNull();
});

it('refuses a status or body outside the specification', function (array|string $body): void {
    mockResultaat($body);

    expect(fn () => klic()->resultaat(POLL_URL))->toThrow(KlicException::class, 'onverwacht antwoord');
})->with([
    'unknown status'           => [['postId' => 'post-1', 'status' => 'Onbekend']],
    'no json'                  => ['<html></html>'],
    'ids are no list'          => [['postId' => 'post-1', 'status' => 'Aangenomen', 'giAanvraagIds' => 'gia-1']],
    'positienummer is no text' => [['postId' => 'post-1', 'status' => 'Aangenomen', 'giAanvraagIds' => [['positienummer' => ['x'], 'giAanvraagId' => 'gia-1']]]],
    'melding is no object'     => [['postId' => 'post-1', 'status' => 'Afgewezen', 'validatiemeldingen' => ['COR0112']]],
    'melding field is no text' => [['postId' => 'post-1', 'status' => 'Afgewezen', 'validatiemeldingen' => [['code' => 'COR0112', 'omschrijving' => ['x']]]]],
    'gradatie is no text'      => [['postId' => 'post-1', 'status' => 'Afgewezen', 'validatiemeldingen' => [['code' => 'COR0112', 'omschrijving' => 'x', 'gradatie' => 1]]]],
    'accepted without id'      => [['postId' => 'post-1', 'status' => 'Aangenomen', 'giAanvraagIds' => [['positienummer' => '0000000010']]]],
]);

it('does not treat an error or redirect as a result', function (int $status): void {
    $mock = mockResultaat('', $status);

    expect(fn () => klic()->resultaat(POLL_URL))->toThrow(ApiException::class, "HTTP {$status}")
        ->and($mock->getLastPendingRequest()->config()->get('allow_redirects'))->toBeFalse();
})->with([302, 401, 503]);

it('accepts an uppercase host and an explicit default port', function (string $url): void {
    mockResultaat(['postId' => 'post-1', 'status' => 'Nieuw']);

    expect(klic()->resultaat($url)?->status)->toBe(AanvraagStatus::Nieuw);
})->with(['https://SERVICE10.Kadaster.NL/x', 'https://service10.kadaster.nl:443/x']);

it('never sends anything to an untrusted pollUrl', function (string $url): void {
    $mock = mockResultaat(['postId' => 'post-1', 'status' => 'Nieuw']);

    expect(fn () => klic()->resultaat($url))->toThrow(KlicException::class, 'niets verstuurd');
    $mock->assertNothingSent();
})->with([
    'http'            => 'http://service10.kadaster.nl/x/resultaat',
    'other host'      => 'https://evil.example/x/resultaat',
    'suffix trick'    => 'https://service10.kadaster.nl.evil.example/x',
    'prefix trick'    => 'https://evilkadaster.nl/x',
    'userinfo'        => 'https://service10.kadaster.nl@evil.example/x',
    'userinfo behind' => 'https://evil.example@service10.kadaster.nl/x',
    'backslash'       => 'https://evil.example\\@service10.kadaster.nl/x',
    'other port'      => 'https://service10.kadaster.nl:8443/x',
    'newline'         => "https://service10.kadaster.nl/x\nHost: evil.example",
    'non-ascii path'  => 'https://service10.kadaster.nl/café',
    'nul byte'        => "https://service10.kadaster.nl/x\0y",
    'idn look-alike'  => 'https://service10.kаdaster.nl/x',
    'relative'        => '/gebiedsinformatieaanvragen/1/resultaat',
    'other kadaster'  => 'https://www.kadaster.nl/x',
]);

it('returns who to call in an emergency', function (): void {
    $belang = ['alleenInInformatiepolygoon' => false, 'contactAanvraag' => ['naam' => 'KLICINFO', 'telefoon' => '0883456789', 'email' => 'klic.testers@kadaster.nl']];
    mockResultaat([
        'postId'                      => 'post-1',
        'status'                      => 'Aangenomen',
        'giAanvraagIds'               => [['giAanvraagId' => 'gia-1']],
        'belanghebbendeNetbeheerders' => [
            ['organisatieNaam' => 'Netbeheerder 1', 'belangen' => [[...$belang, 'isBeheerderVeiligheidsgebied' => true]]],
            ['organisatieNaam' => 'Test Gas Bedrijf', 'belangen' => [[...$belang, 'themas' => ['http://definities.geostandaarden.nl/imkl2015/id/waarde/Thema/gasHogeDruk']]]],
        ],
    ]);

    $contact = new Contactpersoon('KLICINFO', '0883456789', 'klic.testers@kadaster.nl');

    expect(klic()->resultaat(POLL_URL)?->belanghebbendeNetbeheerders)->toEqual([
        new Netbeheerder('Netbeheerder 1', [new Belang(false, true, [], $contact)]),
        new Netbeheerder('Test Gas Bedrijf', [new Belang(false, false, ['gasHogeDruk'], $contact)]),
    ]);
});

it('refuses netbeheerders outside the specification', function (mixed $belangen): void {
    mockResultaat(['postId' => 'post-1', 'status' => 'Aangenomen', 'belanghebbendeNetbeheerders' => [['organisatieNaam' => 'X', 'belangen' => $belangen]]]);

    expect(fn () => klic()->resultaat(POLL_URL))->toThrow(KlicException::class, 'onverwacht antwoord');
})->with([
    'belangen is text'  => ['x'],
    'contact is text'   => [[['contactAanvraag' => 'x']]],
    'themas is text'    => [[['themas' => 'x']]],
    'thema is a number' => [[['themas' => [1]]]],
]);
