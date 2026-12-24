<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Exceptions;

use Qopli\KlicApi\Data\ResponseField;
use Qopli\KlicApi\Data\Validatiemelding;
use SensitiveParameter;

/**
 * Het Kadaster weigerde een request. De message noemt alleen de codes; de omschrijvingen
 * staan in `meldingen`, omdat ze persoonsgegevens uit de aanvraag kunnen herhalen.
 */
final class ApiException extends KlicException
{
    /**
     * @param  list<Validatiemelding>  $meldingen
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly array $meldingen,
    ) {
        parent::__construct($message);
    }

    /**
     * Leest de drie gedocumenteerde foutvormen: validatiemeldingen, `{error, error_description}`
     * en de FoutMelding van de leverings-API.
     */
    public static function fromResponse(string $operation, int $status, #[SensitiveParameter] mixed $body): self
    {
        try {
            $meldingen = self::meldingen($body);
            $codes     = implode(', ', array_column($meldingen, 'code')) ?: 'geen foutcode';
        } catch (KlicException) {
            $meldingen = [];
            $codes     = 'onleesbaar foutbericht';
        }

        return new self(sprintf('Kadaster KLIC gaf HTTP %d op %s: %s', $status, $operation, $codes), $status, $meldingen);
    }

    /**
     * @return list<Validatiemelding>
     *
     * @throws KlicException
     */
    private static function meldingen(#[SensitiveParameter] mixed $body): array
    {
        $meldingen = Validatiemelding::listFrom($body);

        if (isset($body['error'])) {
            $meldingen[] = new Validatiemelding(
                code: ResponseField::text($body['error'], 'error') ?? '',
                omschrijving: ResponseField::text($body['error_description'] ?? null, 'error_description') ?? '',
            );
        }

        if (is_int($body['meldingCode'] ?? null) || is_string($body['meldingCode'] ?? null)) {
            $meldingen[] = new Validatiemelding(
                code: (string) $body['meldingCode'],
                omschrijving: ResponseField::text($body['gebruikerMelding'] ?? null, 'gebruikerMelding') ?? '',
            );
        }

        return $meldingen;
    }
}
