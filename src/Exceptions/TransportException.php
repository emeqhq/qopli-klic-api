<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Exceptions;

use Saloon\Exceptions\Request\FatalRequestException;
use SensitiveParameter;

/**
 * Het Kadaster was niet bereikbaar. De oorspronkelijke fout gaat bewust niet mee als
 * `previous`: die bevat de request met tokens en de volledige URL.
 */
final class TransportException extends KlicException
{
    public static function during(string $operation, #[SensitiveParameter] FatalRequestException $cause): self
    {
        preg_match('/^cURL error (\d+)/', $cause->getMessage(), $matches);

        return new self(sprintf('Kadaster niet bereikbaar bij %s (cURL-fout %s).', $operation, $matches[1] ?? 'onbekend'));
    }
}
