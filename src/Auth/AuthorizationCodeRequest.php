<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Auth;

use Qopli\KlicApi\Data\KlicCredentials;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasFormBody;
use SensitiveParameter;

/**
 * POST /token met grant_type=authorization_code. De code is 30 seconden geldig.
 */
final class AuthorizationCodeRequest extends Request implements HasBody
{
    use HasFormBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly KlicCredentials $credentials,
        #[SensitiveParameter]
        private readonly string $code,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/token';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultBody(): array
    {
        return [
            'client_id'     => $this->credentials->clientId,
            'client_secret' => $this->credentials->clientSecret(),
            'grant_type'    => 'authorization_code',
            'code'          => $this->code,
            'redirect_uri'  => $this->credentials->redirectUri,
        ];
    }
}
