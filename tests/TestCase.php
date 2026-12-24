<?php

declare(strict_types=1);

namespace Emeq\KlicApi\Tests;

use Emeq\KlicApi\KlicServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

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
