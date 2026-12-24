<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

/**
 * Antwoord op een ontvangen aanvraag (HTTP 202). De inhoud is dan nog niet gevalideerd.
 */
final readonly class IngediendeAanvraag
{
    public function __construct(
        public string $postId,
        public string $pollUrl,
    ) {
    }
}
