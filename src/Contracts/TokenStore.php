<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Contracts;

use Qopli\KlicApi\Data\AccessToken;
use Qopli\KlicApi\Data\KlicCredentials;

/**
 * Persistence-seam voor de tokenbundle. De SDK bezit geen token-opslag.
 *
 * get() wordt onder de refresh-lock opnieuw aangeroepen en moet dan de actuele
 * opgeslagen bundle lezen, geen eerder geladen kopie. Sleutel op
 * `$credentials->fingerprint()` of de eigen koppeling, niet op clientId.
 *
 * put() moet duurzaam opslaan voordat hij terugkeert en bij een mislukking een exception
 * gooien. Na een mislukte put() is het zojuist geroteerde refresh-token verloren.
 */
interface TokenStore
{
    public function get(KlicCredentials $credentials): ?AccessToken;

    public function put(KlicCredentials $credentials, AccessToken $token): void;
}
