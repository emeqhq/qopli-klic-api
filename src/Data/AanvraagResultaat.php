<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use Qopli\KlicApi\Enums\AanvraagStatus;
use Qopli\KlicApi\Exceptions\KlicException;
use SensitiveParameter;

/**
 * Resultaat van de validatie. Het Kadaster meldt ook een afkeuring met HTTP 200:
 * controleer `isRejected()` voordat je `giAanvraagIds` gebruikt.
 */
final readonly class AanvraagResultaat
{
    /**
     * @param  list<GiAanvraagId>  $giAanvraagIds
     * @param  list<Validatiemelding>  $validatiemeldingen
     * @param  list<Netbeheerder>  $belanghebbendeNetbeheerders  bij een calamiteit
     */
    public function __construct(
        public string $postId,
        public AanvraagStatus $status,
        public array $giAanvraagIds,
        public array $validatiemeldingen,
        #[SensitiveParameter]
        public array $belanghebbendeNetbeheerders = [],
    ) {
    }

    /**
     * @throws KlicException
     */
    public static function fromResponse(#[SensitiveParameter] mixed $body): self
    {
        $status = is_string($body['status'] ?? null) ? AanvraagStatus::tryFrom($body['status']) : null;

        if (null === $status || ! is_string($body['postId'] ?? null)) {
            throw KlicException::unexpectedResponse('resultaat', 'geen postId of onbekende status');
        }

        $giAanvraagIds = [];

        foreach (ResponseField::objects($body['giAanvraagIds'] ?? null, 'giAanvraagIds') as $item) {
            if ( ! is_string($item['giAanvraagId'] ?? null)) {
                throw KlicException::unexpectedResponse('resultaat', 'giAanvraagIds zonder id');
            }

            $giAanvraagIds[] = new GiAanvraagId($item['giAanvraagId'], ResponseField::text($item['positienummer'] ?? null, 'positienummer'));
        }

        $netbeheerders = [];

        foreach (ResponseField::objects($body['belanghebbendeNetbeheerders'] ?? null, 'belanghebbendeNetbeheerders') as $item) {
            $netbeheerders[] = Netbeheerder::fromResponse($item);
        }

        return new self(
            postId: $body['postId'],
            status: $status,
            giAanvraagIds: $giAanvraagIds,
            validatiemeldingen: Validatiemelding::listFrom($body),
            belanghebbendeNetbeheerders: $netbeheerders,
        );
    }

    public function isRejected(): bool
    {
        return AanvraagStatus::Afgewezen === $this->status || AanvraagStatus::Mislukt === $this->status;
    }
}
