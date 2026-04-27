<?php

declare(strict_types=1);

use AtoBeach\Rates\Rate;

return [

    /*
    |--------------------------------------------------------------------------
    | Driver
    |--------------------------------------------------------------------------
    |
    | The default driver to use for rate retrieval. Built-in drivers:
    |
    | "frankfurter", "fixer", "currencylayer", "exchange-rate-api",
    | "exchangerate-host", "openexchangerates", "fawazahmed",
    | "apilayer-currency-data", "ecb", "config".
    |
    | Register your own with Rates::extend('my-driver', fn () => new MyDriver).
    |
    */

    'driver' => 'frankfurter',

    /*
    |--------------------------------------------------------------------------
    | Driver Fallbacks
    |--------------------------------------------------------------------------
    |
    | The drivers used to retrieve exchange rates if the primary driver
    | is unavailable. Tried in order, first to last.
    |
    */

    'fallbacks' => [
        'exchange-rate-api',
        'openexchangerates',
        'fawazahmed',
        'ecb',
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate
    |--------------------------------------------------------------------------
    |
    | Here you may configure the rate instance that is created and
    | returned from the above drivers. The instance you create
    | must extend the built-in Rate class.
    |
    */

    'rate' => Rate::class,

    /*
    |--------------------------------------------------------------------------
    | Base Currency
    |--------------------------------------------------------------------------
    |
    | The default base currency code to use when one is not provided
    | to the "get" method on the facade or manager.
    |
    */

    'base' => env('RATES_BASE', 'USD'),

    /*
    |--------------------------------------------------------------------------
    | Bases to Warm
    |--------------------------------------------------------------------------
    |
    | The list of base currencies the "rates:refresh" command should warm
    | when run with no arguments. List every base your application fetches
    | — including the "from" side of any conversions, since each conversion
    | fetches a fresh rate keyed by its source currency.
    |
    | Defaults to [config('rates.base')] when this key is not set.
    |
    */

    'bases' => [
        env('RATES_BASE', 'USD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | When enabled, resolved rates are stored in Laravel's cache so
    | repeated calls don't hit the upstream API. Once a cached rate
    | passes the "ttl" threshold it is considered stale — the stale
    | value is returned immediately while a fresh copy is fetched in
    | the background after the response is sent.
    |
    | The "stale_ttl" controls the absolute maximum age before the
    | entry is evicted entirely (forcing a synchronous fetch).
    |
    | The "ttl" may be an integer (seconds), or a strategy string:
    |   - "daily"  — all rates expire at midnight, keeping every
    |                base currency in sync for the entire day.
    |   - "hourly" — all rates expire on the hour boundary.
    |   - 3600     — rolling window of N seconds from fetch time.
    |
    | Using a fixed boundary like "daily" ensures that rates for
    | different base currencies always come from the same refresh
    | cycle, avoiding subtle cross-currency inconsistencies.
    |
    | Drivers that know their own refresh schedule (e.g. the ECB
    | publishes daily at ~16:00 CET) will override the "ttl"
    | automatically so rates stay fresh as long as possible.
    |
    | Note: in long-running processes (queue workers, daemons) the
    | background refresh runs when the process terminates. Stale
    | rates may persist until the cache entry fully expires.
    |
    */

    'cache' => [
        'enabled' => (bool) env('RATES_CACHE_ENABLED', false),
        'store' => env('RATES_CACHE_STORE'), // null = default cache store
        'prefix' => 'rates',
        'ttl' => 'daily',
        'stale_ttl' => 60 * 60 * 6, // Stale-while-revalidate: 6 hours

        /*
         * When enabled, "Rates::get()" only reads from the cache — a miss
         * returns null instead of falling back to a live driver fetch.
         * Use this with a scheduled "rates:refresh" command to keep the
         * cache warm without making API calls during request handling.
         */
        'cache_only' => (bool) env('RATES_CACHE_ONLY', false),

        /*
         * How background refreshes are dispatched when a stale cache entry
         * is served. Use "queue" in long-running runtimes (Octane, queue
         * workers, Reverb) so refreshes happen on the queue rather than at
         * process shutdown. The "queue" option requires a configured queue
         * worker.
         */
        'refresh_via' => env('RATES_REFRESH_VIA', 'terminating'), // 'terminating' | 'queue'
        'refresh_queue' => env('RATES_REFRESH_QUEUE'), // null = default queue
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Client Options
    |--------------------------------------------------------------------------
    |
    | Here you may configure the options used by the underlying
    | Laravel HTTP client. This will be used in drivers that
    | request info via HTTP requests through API services.
    |
    */

    'http' => [
        'timeout' => 3,
        'connect_timeout' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | European Central Bank Configuration
    |--------------------------------------------------------------------------
    |
    | The European Central Bank driver reads exchange rates from the ECB's
    | daily reference file. You may configure a local path to download
    | the file to, as well as the URL used to retrieve the file.
    |
    */

    'ecb' => [
        'local' => [
            'path' => database_path('ecb/eurofxref-daily.xml'),
            'url' => 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml',
        ],
    ],

    'exchange_rate_api' => [
        'key' => env('EXCHANGE_RATE_API_KEY'),
    ],

    'openexchangerates' => [
        'app_id' => env('OPENEXCHANGERATES_APP_ID'),
    ],

    'fixer' => [
        'key' => env('FIXER_KEY'),
    ],

    'currencylayer' => [
        'key' => env('CURRENCYLAYER_KEY'),
    ],

    'exchangerate_host' => [
        'key' => env('EXCHANGERATE_HOST_KEY'),
    ],

    'apilayer_currency_data' => [
        'key' => env('APILAYER_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Snapshot Driver
    |--------------------------------------------------------------------------
    |
    | The Snapshot driver writes the latest successful rate per base
    | currency to a JSON file on disk, then serves it back when used as
    | a fallback. Acts as a "last good rate" backstop for outages where
    | both the cache and upstream APIs are unreachable.
    |
    | Enable to opt into snapshotting; the driver name is "snapshot".
    |
    */

    'snapshot' => [
        'enabled' => (bool) env('RATES_SNAPSHOT_ENABLED', false),
        'path' => storage_path('rates'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Config Driver
    |--------------------------------------------------------------------------
    |
    | The configuration for the Config driver. Define static rate tables
    | per base currency for environments where you prefer to manage
    | exchange rates yourself or want a deterministic fallback.
    |
    */

    'config' => [

        'source' => 'Static Configuration',

        'date' => null,

        'bases' => [
            // 'USD' => [
            //     'EUR' => 0.92,
            //     'GBP' => 0.78,
            // ],
        ],

    ],

];
