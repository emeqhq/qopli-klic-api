<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Http\Request;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;
use SensitiveParameter;

/**
 * POST /gebiedsinformatieaanvragen. De body gaat ongewijzigd mee.
 */
final class SubmitAanvraag extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array<string, mixed>  $aanvraag
     */
    public function __construct(
        #[SensitiveParameter]
        private readonly array $aanvraag,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/gebiedsinformatieaanvragen';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->aanvraag;
    }
}
