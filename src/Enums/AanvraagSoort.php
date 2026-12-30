<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Enums;

/**
 * Waarden van de IMKL-waardelijst AanvraagSoortValue.
 */
enum AanvraagSoort: string
{
    case Graafmelding        = 'graafmelding';
    case Orientatieverzoek   = 'orientatieverzoek';
    case Calamiteitenmelding = 'calamiteitenmelding';
}
