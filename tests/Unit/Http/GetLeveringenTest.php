<?php

declare(strict_types=1);

use Qopli\KlicApi\Exceptions\ApiException;
use Qopli\KlicApi\Exceptions\KlicException;
use Qopli\KlicApi\Http\Request\GetLeveringen;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

/**
 * @param  array<string, mixed>|string  $body
 */
function mockLeveringen(array|string $body, int $status = 200): MockClient
{
    return MockClient::global([GetLeveringen::class => MockResponse::make($body, $status)]);
}

it('returns the deliveries, with booleans and numbers sent as text', function (): void {
    $mock = mockLeveringen(['gebiedsinformatieLeveringen' => [
        ['giAanvraagId' => 'gia-1', 'leveringsvolgnummer' => '2', 'isVeiligheidsgebiedGeraakt' => 'false', 'datumLeveringSamengesteld' => '2017-11-02T09:16:01+01', 'indicatieLeveringCompleet' => 'true', 'giLeveringUrl' => ZIP_URL],
        ['giAanvraagId' => 'gia-1', 'leveringsvolgnummer' => 1, 'isVeiligheidsgebiedGeraakt' => false, 'datumLeveringSamengesteld' => '2017-11-02T09:00:00+01', 'indicatieLeveringCompleet' => false, 'giLeveringUrl' => ZIP_URL],
    ]]);
    $leveringen = klic()->leveringen('gia-1');

    expect($mock->getLastPendingRequest()->getUrl())->toBe(TEST_BASE . '/gebiedsinformatieleveringen')
        ->and($mock->getLastPendingRequest()->query()->all())->toBe(['giAanvraagId' => 'gia-1'])
        ->and($leveringen)->toHaveCount(2)
        ->and($leveringen[0]->giAanvraagId)->toBe('gia-1')
        ->and($leveringen[0]->leveringsvolgnummer)->toBe(2)
        ->and($leveringen[0]->isVeiligheidsgebiedGeraakt)->toBeFalse()
        ->and($leveringen[0]->indicatieLeveringCompleet)->toBeTrue()
        ->and($leveringen[0]->datumLeveringSamengesteld)->toBe('2017-11-02T09:16:01+01')
        ->and($leveringen[0]->giLeveringUrl())->toBe(ZIP_URL)
        ->and($leveringen[1]->indicatieLeveringCompleet)->toBeFalse();
});

it('has no download url when a veiligheidsgebied is touched', function (): void {
    mockLeveringen(['gebiedsinformatieLeveringen' => [
        ['giAanvraagId' => 'gia-1', 'leveringsvolgnummer' => '1', 'isVeiligheidsgebiedGeraakt' => 'true'],
    ]]);
    $levering = klic()->leveringen('gia-1')[0];

    expect($levering->isVeiligheidsgebiedGeraakt)->toBeTrue()
        ->and($levering->giLeveringUrl())->toBeNull()
        ->and($levering->indicatieLeveringCompleet)->toBeNull()
        ->and($levering->datumLeveringSamengesteld)->toBeNull();
});

it('tells not started from in production', function (): void {
    mockLeveringen(['status' => 404, 'meldingCode' => 1, 'gebruikerMelding' => 'Niet gevonden', 'ontwikkelaarMelding' => 'x'], 404);
    expect(klic()->leveringen('gia-1'))->toBeNull();

    MockClient::destroyGlobal();
    mockLeveringen(['gebiedsinformatieLeveringen' => []]);
    expect(klic()->leveringen('gia-1'))->toBe([]);
});

it('reads the FoutMelding of the delivery api', function (int|string $meldingCode): void {
    mockLeveringen(['status' => 403, 'meldingCode' => $meldingCode, 'gebruikerMelding' => 'Geen rechten', 'ontwikkelaarMelding' => 'x'], 403);

    try {
        klic()->leveringen('gia-1');
        $this->fail('expected ApiException');
    } catch (ApiException $e) {
        expect($e->status)->toBe(403)
            ->and($e->meldingen[0]->code)->toBe('1234')
            ->and($e->meldingen[0]->omschrijving)->toBe('Geen rechten');
    }
})->with(['number' => [1234], 'text' => ['1234']]);

it('refuses a delivery outside the specification', function (array|string $body): void {
    mockLeveringen($body);

    expect(fn () => klic()->leveringen('gia-1'))->toThrow(KlicException::class, 'onverwacht antwoord');
})->with([
    'no list'                      => [['x' => 1]],
    'no json'                      => ['<html></html>'],
    'url is no text'               => [['gebiedsinformatieLeveringen' => [['giAanvraagId' => 'gia-1', 'leveringsvolgnummer' => 1, 'isVeiligheidsgebiedGeraakt' => false, 'giLeveringUrl' => ['x']]]]],
    'datum is no text'             => [['gebiedsinformatieLeveringen' => [['giAanvraagId' => 'gia-1', 'leveringsvolgnummer' => 1, 'isVeiligheidsgebiedGeraakt' => false, 'datumLeveringSamengesteld' => 20171102]]]],
    'unreadable compleet'          => [['gebiedsinformatieLeveringen' => [['giAanvraagId' => 'gia-1', 'leveringsvolgnummer' => 1, 'isVeiligheidsgebiedGeraakt' => false, 'indicatieLeveringCompleet' => 'misschien']]]],
    'unreadable veiligheidsgebied' => [['gebiedsinformatieLeveringen' => [['giAanvraagId' => 'gia-1', 'leveringsvolgnummer' => 1, 'isVeiligheidsgebiedGeraakt' => 'misschien']]]],
]);
