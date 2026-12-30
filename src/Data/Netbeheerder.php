<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use Qopli\KlicApi\Exceptions\KlicException;
use SensitiveParameter;

/**
 * Een netbeheerder met leidingen in het gebied van een calamiteit.
 */
final readonly class Netbeheerder
{
    /**
     * @param  list<Belang>  $belangen
     */
    public function __construct(
        public string $organisatieNaam,
        #[SensitiveParameter]
        public array $belangen,
    ) {
    }

    /**
     * @param  array<mixed>  $item
     *
     * @throws KlicException
     */
    public static function fromResponse(#[SensitiveParameter] array $item): self
    {
        $belangen = [];

        foreach (ResponseField::objects($item['belangen'] ?? null, 'belangen') as $belang) {
            $belangen[] = Belang::fromResponse($belang);
        }

        return new self(
            organisatieNaam: ResponseField::text($item['organisatieNaam'] ?? null, 'organisatieNaam') ?? '',
            belangen: $belangen,
        );
    }
}
