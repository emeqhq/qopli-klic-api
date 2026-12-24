<?php

declare(strict_types=1);

use Qopli\KlicApi\Exceptions\ApiException;
use Qopli\KlicApi\Exceptions\KlicException;
use Qopli\KlicApi\Http\Request\SubmitAanvraag;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

const AANVRAAG = ['bestelling' => ['postId' => '11111111-1111-4111-8111-111111111111'], 'gebiedsinformatieAanvragen' => []];

it('posts the aanvraag unchanged and returns the postId and pollUrl', function (string $environment, string $url): void {
    config()->set('klic.environment', $environment);
    $mock      = MockClient::global([SubmitAanvraag::class => MockResponse::make(['postId' => 'post-1', 'pollUrl' => POLL_URL], 202)]);
    $ingediend = klic()->submit(AANVRAAG);
    $sent      = $mock->getLastPendingRequest();

    expect($sent->getUrl())->toBe($url)
        ->and($sent->getMethod()->value)->toBe('POST')
        ->and($sent->body()->all())->toBe(AANVRAAG)
        ->and($sent->headers()->get('Content-Type'))->toBe('application/json')
        ->and($sent->headers()->get('Authorization'))->toBe('Bearer ' . ACCESS_OLD)
        ->and($ingediend->postId)->toBe('post-1')
        ->and($ingediend->pollUrl)->toBe(POLL_URL);
})->with([
    'test'       => ['test', 'https://service10.kadaster.nl/klic/ntd/aanvragen/v1/gebiedsinformatieaanvragen'],
    'production' => ['production', 'https://service10.kadaster.nl/klic/aanvragen/v1/gebiedsinformatieaanvragen'],
]);

it('turns a refusal into an exception with code and message list', function (int $status, string $key, string $code): void {
    MockClient::global([SubmitAanvraag::class => MockResponse::make([
        $key => [['gradatie' => 'ERROR', 'code' => $code, 'omschrijving' => 'Niet toegestaan voor jan@example.test.']],
    ], $status)]);

    try {
        klic()->submit(AANVRAAG);
        $this->fail('expected ApiException');
    } catch (ApiException $e) {
        expect($e->status)->toBe($status)
            ->and($e->getMessage())->toContain("HTTP {$status}")->toContain($code)->not->toContain('jan@example.test')
            ->and($e->meldingen)->toHaveCount(1)
            ->and($e->meldingen[0]->code)->toBe($code)
            ->and($e->meldingen[0]->gradatie)->toBe('ERROR')
            ->and($e->meldingen[0]->omschrijving)->toBe('Niet toegestaan voor jan@example.test.');
    }
})->with([
    'model'                   => [400, 'validatiemeldingen', 'COR9000'],
    'postId'                  => [406, 'validatiemeldingen', 'COR9001'],
    'relatienummer'           => [422, 'validatiemeldingen', 'COR9004'],
    'orderblokkade'           => [403, 'validatiemeldingen', 'COR9005'],
    'swagger spelling'        => [422, 'Validatiemeldingen', 'COR9003'],
    'refusal with status 200' => [200, 'validatiemeldingen', 'COR9003'],
]);

it('reports a 401 with the error and its description', function (): void {
    MockClient::global([SubmitAanvraag::class => MockResponse::make(['error' => 'invalid_token', 'error_description' => 'The access token provided is expired'], 401)]);

    try {
        klic()->submit(AANVRAAG);
        $this->fail('expected ApiException');
    } catch (ApiException $e) {
        expect($e->status)->toBe(401)
            ->and($e->meldingen[0]->code)->toBe('invalid_token')
            ->and($e->meldingen[0]->omschrijving)->toBe('The access token provided is expired');
    }
});

it('reports a 503 without a json body', function (): void {
    MockClient::global([SubmitAanvraag::class => MockResponse::make('{ Service is niet beschikbaar. }', 503)]);

    try {
        klic()->submit(AANVRAAG);
        $this->fail('expected ApiException');
    } catch (ApiException $e) {
        expect($e->status)->toBe(503)->and($e->meldingen)->toBe([]);
    }
});

it('does not accept a 202 without a pollUrl', function (): void {
    MockClient::global([SubmitAanvraag::class => MockResponse::make(['postId' => 'post-1'], 202)]);

    expect(fn () => klic()->submit(AANVRAAG))->toThrow(KlicException::class, 'onverwacht antwoord');
});

it('keeps the HTTP status when the error body is unreadable', function (array $body): void {
    MockClient::global([SubmitAanvraag::class => MockResponse::make($body, 422)]);

    try {
        klic()->submit(AANVRAAG);
        $this->fail('expected ApiException');
    } catch (ApiException $e) {
        expect($e->status)->toBe(422)
            ->and($e->meldingen)->toBe([])
            ->and($e->getMessage())->toContain('HTTP 422')->toContain('onleesbaar');
    }
})->with([
    'omschrijving is no text'      => [['validatiemeldingen' => [['code' => 'COR9004', 'omschrijving' => ['x']]]]],
    'meldingen is no list'         => [['validatiemeldingen' => 'COR9004']],
    'error_description is no text' => [['error' => 'invalid_token', 'error_description' => ['x']]],
    'gebruikerMelding is no text'  => [['meldingCode' => 1, 'gebruikerMelding' => ['x']]],
]);
