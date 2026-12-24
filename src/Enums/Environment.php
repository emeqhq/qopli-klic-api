<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Enums;

/**
 * KLIC-omgeving voor grondroerders. `Test` is de Externe Test Omgeving (ETO).
 */
enum Environment: string
{
    case Test       = 'test';
    case Production = 'production';

    public function baseUrl(): string
    {
        return match ($this) {
            self::Test       => 'https://service10.kadaster.nl/klic/ntd/aanvragen/v1',
            self::Production => 'https://service10.kadaster.nl/klic/aanvragen/v1',
        };
    }

    public function scope(): string
    {
        return match ($this) {
            self::Test       => 'klic.eto.b2baanvraag',
            self::Production => 'klic.b2baanvraag',
        };
    }
}
