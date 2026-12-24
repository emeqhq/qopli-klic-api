<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Tests\Support;

use Closure;
use Qopli\KlicApi\Contracts\TokenStore;
use Qopli\KlicApi\Data\AccessToken;
use Qopli\KlicApi\Data\KlicCredentials;

/**
 * In-memory TokenStore die elke put() bewaart en per get() een parallelle winnaar kan simuleren.
 */
final class RecordingTokenStore implements TokenStore
{
    /** @var list<AccessToken> */
    public array $puts = [];

    public int $gets = 0;

    /**
     * @param  (Closure(int): ?AccessToken)|null  $onGet
     */
    public function __construct(
        private ?AccessToken $current = null,
        private readonly ?Closure $onGet = null,
    ) {
    }

    public function get(KlicCredentials $credentials): ?AccessToken
    {
        $this->gets++;

        return null !== $this->onGet ? ($this->onGet)($this->gets) : $this->current;
    }

    public function put(KlicCredentials $credentials, AccessToken $token): void
    {
        $this->puts[]  = $token;
        $this->current = $token;
    }
}
