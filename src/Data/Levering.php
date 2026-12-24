<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use Qopli\KlicApi\Exceptions\KlicException;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * Eén (deel)levering. Bij een geraakt veiligheidsgebied zijn datum, volledigheid en
 * downloadlink er niet.
 */
final readonly class Levering
{
    private SensitiveParameterValue $giLeveringUrl;

    public function __construct(
        public string $giAanvraagId,
        public int $leveringsvolgnummer,
        public bool $isVeiligheidsgebiedGeraakt,
        public ?string $datumLeveringSamengesteld,
        public ?bool $indicatieLeveringCompleet,
        #[SensitiveParameter]
        ?string $giLeveringUrl,
    ) {
        $this->giLeveringUrl = new SensitiveParameterValue($giLeveringUrl);
    }

    /**
     * @throws KlicException
     */
    public static function fromResponse(#[SensitiveParameter] mixed $item): self
    {
        $veiligheidsgebied = ResponseField::bool($item['isVeiligheidsgebiedGeraakt'] ?? null, 'isVeiligheidsgebiedGeraakt');

        if (null === $veiligheidsgebied || ! is_string($item['giAanvraagId'] ?? null) || ! is_numeric($item['leveringsvolgnummer'] ?? null)) {
            throw KlicException::unexpectedResponse('leveringen', 'levering zonder verplichte velden');
        }

        return new self(
            giAanvraagId: $item['giAanvraagId'],
            leveringsvolgnummer: (int) $item['leveringsvolgnummer'],
            isVeiligheidsgebiedGeraakt: $veiligheidsgebied,
            datumLeveringSamengesteld: ResponseField::text($item['datumLeveringSamengesteld'] ?? null, 'datumLeveringSamengesteld'),
            indicatieLeveringCompleet: ResponseField::bool($item['indicatieLeveringCompleet'] ?? null, 'indicatieLeveringCompleet'),
            giLeveringUrl: ResponseField::text($item['giLeveringUrl'] ?? null, 'giLeveringUrl'),
        );
    }

    /**
     * De downloadlink werkt mogelijk zonder token en is daarom alleen via deze methode leesbaar.
     */
    public function giLeveringUrl(): ?string
    {
        return $this->giLeveringUrl->getValue();
    }
}
