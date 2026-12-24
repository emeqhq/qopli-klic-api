<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Exceptions;

use RuntimeException;

/**
 * Basis-exception voor elke fout uit qopli/klic-api. Draagt nooit tokens, secrets of URL's.
 */
class KlicException extends RuntimeException
{
    public static function untrustedUrl(string $field): self
    {
        return new self("{$field} is geen https-URL op een toegestane kadaster.nl-host; er is niets verstuurd.");
    }

    public static function unexpectedResponse(string $operation, string $reason): self
    {
        return new self("Kadaster KLIC gaf een onverwacht antwoord op {$operation}: {$reason}.");
    }
}
