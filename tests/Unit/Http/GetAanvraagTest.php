<?php

declare(strict_types=1);

use Qopli\KlicApi\Data\AanvraagNummers;
use Qopli\KlicApi\Exceptions\ApiException;
use Qopli\KlicApi\Exceptions\KlicException;
use Qopli\KlicApi\Http\Request\GetAanvraag;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

/**
 * @param  array<string, mixed>|string  $body
 */
function mockAanvraag(array|string $body, int $status = 200): MockClient
{
    return MockClient::global([GetAanvraag::class => MockResponse::make($body, $status)]);
}

it('reads the numbers of one aanvraag', function (): void {
    $mock    = mockAanvraag(['giAanvraagId' => 'gia-1', 'klicMeldnummer' => '17G000649', 'ordernummer' => '2015000924', 'aanvrager' => ['contactpersoon' => ['naam' => 'Jan']]]);
    $nummers = klic()->nummers('gia/1');
    $sent    = $mock->getLastPendingRequest();

    expect($nummers?->klicMeldnummer)->toBe('17G000649')
        ->and($nummers?->ordernummer)->toBe('2015000924')
        ->and($sent->getUrl())->toBe(TEST_BASE . '/gebiedsinformatieAanvragen/gia%2F1')
        ->and($sent->getMethod()->value)->toBe('GET')
        ->and($sent->headers()->get('Authorization'))->toBe('Bearer ' . ACCESS_OLD);
});

it('has no numbers before the Kadaster has set them', function (): void {
    mockAanvraag(['giAanvraagId' => 'gia-1']);

    expect(klic()->nummers('gia-1'))->toEqual(new AanvraagNummers(null, null));
});

it('tells an aanvraag that is not known', function (): void {
    mockAanvraag(['status' => 404, 'meldingCode' => 1, 'gebruikerMelding' => 'Niet gevonden'], 404);

    expect(klic()->nummers('gia-1'))->toBeNull();
});

it('refuses an answer outside the specification', function (array|string $body): void {
    mockAanvraag($body);

    expect(fn () => klic()->nummers('gia-1'))->toThrow(KlicException::class, 'onverwacht antwoord');
})->with([
    'no json'           => ['<html></html>'],
    'number is no text' => [['giAanvraagId' => 'gia-1', 'klicMeldnummer' => 17]],
]);

it('reports a refusal', function (): void {
    mockAanvraag(['status' => 403, 'meldingCode' => 1234, 'gebruikerMelding' => 'Geen rechten'], 403);

    expect(fn () => klic()->nummers('gia-1'))->toThrow(ApiException::class, 'HTTP 403');
});
