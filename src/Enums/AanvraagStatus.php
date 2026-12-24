<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Enums;

/**
 * Waarden van `status` op de pollUrl (GIA-POST-API v0.89, tabblad POLL-Response messages).
 */
enum AanvraagStatus: string
{
    case Nieuw      = 'Nieuw';
    case Aangenomen = 'Aangenomen';
    case Afgewezen  = 'Afgewezen';
    case Mislukt    = 'Mislukt';
}
