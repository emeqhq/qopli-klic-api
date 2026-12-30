<?php

declare(strict_types=1);

/**
 * Configuratie voor qopli/klic-api.
 */
return [

    /*
     * `test` (ETO, voor grondroerders) of `production`. Bepaalt basis-URL en scope.
     */
    'environment' => env('KLIC_ENVIRONMENT', 'test'),

    'cache' => [
        /*
         * Cache-store voor de refresh-lock (Cache::lock). MOET een atomic-lock-
         * driver zijn (redis/database/memcached/dynamodb/array). Null = default store.
         */
        'lock_store' => env('KLIC_LOCK_STORE'),

        /*
         * Seconden vóór de echte expiry (3600 s) waarop we al refreshen.
         */
        'ttl_safety_margin' => 300,
    ],

    'http' => [
        'timeout' => 30,

        /*
         * Hoogste aantal seconden zonder nieuwe data tijdens een download, niet de totale duur.
         */
        'download_timeout' => 30,
    ],

];
