<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Qopli\KlicApi\KlicServiceProvider;

class TestCase extends Orchestra
{
    public function getEnvironmentSetUp($app): void
    {
        config()->set('cache.default', 'array');
    }

    protected function getPackageProviders($app): array
    {
        return [
            KlicServiceProvider::class,
        ];
    }
}
