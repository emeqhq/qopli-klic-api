<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use Qopli\KlicApi\Exceptions\KlicException;
use SensitiveParameter;

/**
 * Leest velden uit een antwoord van het Kadaster en weigert een type buiten de specificatie.
 */
final class ResponseField
{
    /**
     * @throws KlicException
     */
    public static function text(#[SensitiveParameter] mixed $value, string $field): ?string
    {
        return null === $value || is_string($value) ? $value : throw self::wrongType($field);
    }

    /**
     * @return list<array<mixed>>
     *
     * @throws KlicException
     */
    public static function objects(#[SensitiveParameter] mixed $value, string $field): array
    {
        if (null === $value) {
            return [];
        }

        if ( ! is_array($value) || array_filter($value, is_array(...)) !== $value) {
            throw self::wrongType($field);
        }

        return array_values($value);
    }

    /**
     * De voorbeelden sturen "true" en "false" als tekst, de Swagger als boolean.
     *
     * @throws KlicException
     */
    public static function bool(#[SensitiveParameter] mixed $value, string $field): ?bool
    {
        return null === $value
            ? null
            : filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? throw self::wrongType($field);
    }

    private static function wrongType(string $field): KlicException
    {
        return KlicException::unexpectedResponse($field, 'onbekend type');
    }
}
