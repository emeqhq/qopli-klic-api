<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\PumpStream;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Qopli\KlicApi\Exceptions\ApiException;
use Qopli\KlicApi\Exceptions\KlicException;
use Qopli\KlicApi\Exceptions\TransportException;
use Qopli\KlicApi\Http\Request\DownloadLevering;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

const ZIP = "PK\x03\x04fake";

/**
 * @return list<?string>
 */
function bearersSent(MockClient $mock): array
{
    return array_map(
        static fn ($response): ?string => $response->getPendingRequest()->headers()->get('Authorization'),
        $mock->getRecordedResponses(),
    );
}

it('downloads the zip without the token', function (): void {
    $mock = MockClient::global([DownloadLevering::class => MockResponse::make(ZIP)]);

    expect(klic()->downloadLevering(ZIP_URL)->getContents())->toBe(ZIP)
        ->and($mock->getLastPendingRequest()->getUrl())->toBe(ZIP_URL)
        ->and($mock->getLastPendingRequest()->config()->get('allow_redirects'))->toBeFalse()
        ->and(bearersSent($mock))->toBe([null]);
});

it('streams the zip instead of keeping it in a temporary file', function (): void {
    $mock = MockClient::global([DownloadLevering::class => MockResponse::make(ZIP, headers: ['Content-Length' => '8'])]);
    $zip  = klic()->downloadLevering(ZIP_URL);

    expect($mock->getLastPendingRequest()->config()->get('stream'))->toBeTrue()
        ->and($zip->getSize())->toBe(8)
        ->and($zip->getContents())->toBe(ZIP);
});

it('reports a line that falls silent as a transport error', function (int $status): void {
    MockClient::global([DownloadLevering::class => new class ([], $status) extends MockResponse {
        public function createPsrResponse(ResponseFactoryInterface $responseFactory, StreamFactoryInterface $streamFactory): ResponseInterface
        {
            return parent::createPsrResponse($responseFactory, $streamFactory)
                ->withBody(new PumpStream(static fn () => throw new RuntimeException('Read timed out')));
        }
    }]);

    expect(fn () => klic()->downloadLevering(ZIP_URL))->toThrow(TransportException::class);
})->with([200, 404]);

it('tries once more with the token when the api host asks for it', function (int $status): void {
    $mock = MockClient::global([MockResponse::make('', $status), MockResponse::make(ZIP)]);

    expect(klic()->downloadLevering(ZIP_URL)->getContents())->toBe(ZIP)
        ->and(bearersSent($mock))->toBe([null, 'Bearer ' . ACCESS_OLD]);
})->with([401, 403]);

it('never sends the token to another kadaster host', function (): void {
    $mock = MockClient::global([DownloadLevering::class => MockResponse::make('', 401)]);

    expect(fn () => klic()->downloadLevering('https://downloads.kadaster.nl/x.zip'))->toThrow(ApiException::class, 'HTTP 401')
        ->and(bearersSent($mock))->toBe([null]);
});

it('refuses a response that is not the zip', function (int $status, string $body, string $exception): void {
    MockClient::global([DownloadLevering::class => MockResponse::make($body, $status)]);

    expect(fn () => klic()->downloadLevering(ZIP_URL))->toThrow($exception);
})->with([
    'login page' => [200, '<html>Inloggen</html>', KlicException::class],
    'redirect'   => [302, '', ApiException::class],
    'expired'    => [404, '', ApiException::class],
]);

it('never sends anything to an untrusted download url', function (string $url): void {
    $mock = MockClient::global([DownloadLevering::class => MockResponse::make(ZIP)]);

    expect(fn () => klic()->downloadLevering($url))->toThrow(KlicException::class, 'niets verstuurd');
    $mock->assertNothingSent();
})->with(['http://service10.kadaster.nl/x.zip', 'https://evil.example/x.zip', 'https://kadaster.nl.evil.example/x.zip', 'https://-evil.kadaster.nl/x.zip', 'https://evil-.kadaster.nl/x.zip', 'https://downloads.kadaster.nl/café.zip', "https://downloads.kadaster.nl/x\0.zip", 'https://kаdaster.nl/x.zip']);
