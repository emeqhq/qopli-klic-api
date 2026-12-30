<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use Qopli\KlicApi\Exceptions\KlicException;
use SensitiveParameter;

/**
 * Wat een netbeheerder in het gebied heeft, en wie de grondroerder daarover belt.
 */
final readonly class Belang
{
    /**
     * @param  list<string>  $themas  waarden uit de IMKL-waardelijst Thema, zonder URI
     */
    public function __construct(
        public bool $alleenInInformatiepolygoon,
        public bool $isBeheerderVeiligheidsgebied,
        public array $themas,
        #[SensitiveParameter]
        public Contactpersoon $contactAanvraag,
    ) {
    }

    /**
     * @param  array<mixed>  $item
     *
     * @throws KlicException
     */
    public static function fromResponse(#[SensitiveParameter] array $item): self
    {
        $contact = $item['contactAanvraag'] ?? [];
        $themas  = $item['themas'] ?? [];

        if ( ! is_array($contact) || ! is_array($themas)) {
            throw KlicException::unexpectedResponse('belangen', 'onbekend type');
        }

        return new self(
            alleenInInformatiepolygoon: ResponseField::bool($item['alleenInInformatiepolygoon'] ?? null, 'alleenInInformatiepolygoon') ?? false,
            isBeheerderVeiligheidsgebied: ResponseField::bool($item['isBeheerderVeiligheidsgebied'] ?? null, 'isBeheerderVeiligheidsgebied') ?? false,
            themas: array_values(array_map(static fn (mixed $thema): string => basename(ResponseField::text($thema, 'themas') ?? ''), $themas)),
            contactAanvraag: new Contactpersoon(
                naam: ResponseField::text($contact['naam'] ?? null, 'naam'),
                telefoon: ResponseField::text($contact['telefoon'] ?? null, 'telefoon'),
                email: ResponseField::text($contact['email'] ?? null, 'email'),
            ),
        );
    }
}
