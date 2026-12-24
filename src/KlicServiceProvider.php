<?php

declare(strict_types=1);

namespace Qopli\KlicApi;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class KlicServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('klic-api')
            ->hasConfigFile('klic');
    }
}
