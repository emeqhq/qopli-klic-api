<?php

declare(strict_types=1);

namespace Qopli\KlicApi;

use SensitiveParameter;

/**
 * Controle op URL's die het Kadaster in een antwoord meestuurt.
 */
final class KadasterUrl
{
    public const API_HOST = 'service10.kadaster.nl';

    /**
     * De host van een https-URL op kadaster.nl of een subdomein, anders null. Een URL met
     * inloggegevens, een andere poort, een backslash, spaties, stuurtekens of tekens buiten ASCII
     * telt niet.
     */
    public static function host(#[SensitiveParameter] string $url): ?string
    {
        return 1 === preg_match('~\Ahttps://((?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)*kadaster\.nl)(?::443)?/[\x21-\x5B\x5D-\x7E]*\z~i', $url, $matches)
            ? mb_strtolower($matches[1])
            : null;
    }
}
