<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Auth;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Qopli\KlicApi\Contracts\TokenStore;
use Qopli\KlicApi\Data\AccessToken;
use Qopli\KlicApi\Data\KlicCredentials;
use Qopli\KlicApi\Exceptions\AuthenticationException;
use Qopli\KlicApi\Exceptions\KlicException;
use Qopli\KlicApi\Exceptions\TransportException;

/**
 * Levert het access-token voor de interactieve login (authorization_code met roterend
 * refresh-token). Ververst binnen de safety-margin onder een lock per koppeling en
 * slaat de nieuwe bundle op vóór gebruik.
 */
final class OAuthAuthenticator
{
    /** Langer dan de timeout van AuthConnector, anders verversen twee processen tegelijk. */
    public const LOCK_TTL_SECONDS = 20;

    public function __construct(
        private readonly KlicCredentials $credentials,
        private readonly TokenStore $tokenStore,
        private readonly AuthConnector $authConnector,
        private readonly CacheFactory $cacheFactory,
        private readonly ?string $lockStore = null,
        private readonly int $safetyMarginSeconds = 300,
        private readonly int $lockWaitSeconds = 15,
    ) {
    }

    /**
     * Het opgeslagen token, zo nodig eerst ververst.
     *
     * @throws AuthenticationException|TransportException
     */
    public function token(): AccessToken
    {
        $token = $this->storedToken();

        return $token->isExpired($this->safetyMarginSeconds) ? $this->refreshUnderLock($token, force: false) : $token;
    }

    /**
     * Ververst ongeacht de expiry, voor na een 401 of een periodieke verversing.
     *
     * @throws AuthenticationException|TransportException
     */
    public function forceRefresh(): AccessToken
    {
        return $this->refreshUnderLock($this->storedToken(), force: true);
    }

    private function storedToken(): AccessToken
    {
        return $this->tokenStore->get($this->credentials) ?? throw AuthenticationException::notAuthenticated();
    }

    private function refreshUnderLock(AccessToken $stale, bool $force): AccessToken
    {
        $lock = $this->newLock();

        try {
            $lock->block($this->lockWaitSeconds);
        } catch (LockTimeoutException) {
            throw AuthenticationException::lockTimeout();
        }

        try {
            $current        = $this->storedToken();
            $alreadyRotated = $current->accessToken() !== $stale->accessToken();

            if ($force ? $alreadyRotated : ! $current->isExpired($this->safetyMarginSeconds)) {
                return $current;
            }

            $rotated = $this->authConnector->refresh($this->credentials, $current);

            $this->tokenStore->put($this->credentials, $rotated);

            return $rotated;
        } finally {
            $lock->release();
        }
    }

    private function newLock(): Lock
    {
        $store = $this->cacheFactory->store($this->lockStore)->getStore();

        if ( ! $store instanceof LockProvider) {
            throw new KlicException('De refresh-lock vereist een cache-store met atomic locks. Configureer klic.cache.lock_store.');
        }

        return $store->lock('klic_refresh_' . $this->credentials->fingerprint(), self::LOCK_TTL_SECONDS);
    }
}
