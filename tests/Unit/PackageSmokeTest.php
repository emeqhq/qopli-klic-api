<?php

declare(strict_types=1);

use Illuminate\Contracts\Container\BindingResolutionException;
use Qopli\KlicApi\Contracts\KlicCredentialResolver;
use Qopli\KlicApi\Klic;

it('defaults to the test environment', function (): void {
    expect(config('klic.environment'))->toBe('test');
});

it('names the contract the host still has to bind', function (): void {
    expect(fn () => app(Klic::class))->toThrow(BindingResolutionException::class, KlicCredentialResolver::class);
});
