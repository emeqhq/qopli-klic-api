<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use InvalidArgumentException;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * OAuth2-credentials voor één koppeling. `clientId`, `clientSecret` en `redirectUri`
 * horen bij de app-registratie; `connectionRef` is het id van de koppeling bij de host.
 */
final readonly class KlicCredentials
{
    private SensitiveParameterValue $clientSecret;

    public function __construct(
        public string $clientId,
        #[SensitiveParameter]
        string $clientSecret,
        public string $redirectUri,
        public string $connectionRef,
    ) {
        foreach (['clientId' => $clientId, 'clientSecret' => $clientSecret, 'redirectUri' => $redirectUri, 'connectionRef' => $connectionRef] as $field => $value) {
            if ('' === $value) {
                throw new InvalidArgumentException("KlicCredentials: {$field} may not be empty.");
            }
        }

        $this->clientSecret = new SensitiveParameterValue($clientSecret);
    }

    public function clientSecret(): string
    {
        return $this->clientSecret->getValue();
    }

    /**
     * Stabiele per-koppeling sleutel voor de refresh-lock; bevat nooit de secret.
     */
    public function fingerprint(): string
    {
        return hash('sha256', $this->clientId . '|' . $this->connectionRef);
    }
}
