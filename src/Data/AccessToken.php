<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use DateTimeImmutable;
use InvalidArgumentException;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * Tokenbundle van het Kadaster. De tokens zelf zijn alleen via de methodes leesbaar
 * en komen niet in dumps of json.
 */
final readonly class AccessToken
{
    private SensitiveParameterValue $accessToken;

    private SensitiveParameterValue $refreshToken;

    public function __construct(
        #[SensitiveParameter]
        string $accessToken,
        #[SensitiveParameter]
        string $refreshToken,
        public DateTimeImmutable $expiresAt,
        public ?string $scope = null,
    ) {
        if ('' === $accessToken || '' === $refreshToken) {
            throw new InvalidArgumentException('AccessToken: accessToken and refreshToken may not be empty.');
        }

        $this->accessToken  = new SensitiveParameterValue($accessToken);
        $this->refreshToken = new SensitiveParameterValue($refreshToken);
    }

    public function accessToken(): string
    {
        return $this->accessToken->getValue();
    }

    public function refreshToken(): string
    {
        return $this->refreshToken->getValue();
    }

    public function isExpired(int $safetyMarginSeconds = 0): bool
    {
        return new DateTimeImmutable("+{$safetyMarginSeconds} seconds") >= $this->expiresAt;
    }
}
