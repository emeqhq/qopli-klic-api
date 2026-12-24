<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Exceptions;

/**
 * Fout bij inloggen of verversen. `requiresReconsent` is alleen true als het Kadaster
 * het refresh-token weigert (`invalid_grant`, RFC 6749 §5.2): de gebruiker moet opnieuw inloggen.
 */
final class AuthenticationException extends KlicException
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $error = null,
        public readonly bool $requiresReconsent = false,
    ) {
        parent::__construct($message);
    }

    public static function notAuthenticated(): self
    {
        return new self('Geen opgeslagen Kadaster-token voor deze koppeling. De gebruiker moet eerst inloggen.');
    }

    public static function lockTimeout(): self
    {
        return new self('Kon de refresh-lock niet krijgen: een parallelle refresh duurt te lang.');
    }

    public static function refused(string $grant, int $status, ?string $error): self
    {
        return new self(
            sprintf('Kadaster weigerde %s met HTTP %d: %s', $grant, $status, $error ?? 'onbekende fout'),
            $status,
            $error,
            'refresh_token' === $grant && 'invalid_grant' === $error,
        );
    }

    public static function incompleteTokenResponse(string $grant): self
    {
        return new self("Kadaster gaf een onvolledige token-respons op {$grant}.");
    }
}
