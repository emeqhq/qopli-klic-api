<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Data;

use SensitiveParameter;

final readonly class Contactpersoon
{
    public function __construct(
        #[SensitiveParameter]
        public ?string $naam,
        #[SensitiveParameter]
        public ?string $telefoon,
        #[SensitiveParameter]
        public ?string $email,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return Aanvraag::filled(['naam' => $this->naam, 'telefoon' => $this->telefoon, 'email' => $this->email]);
    }
}
