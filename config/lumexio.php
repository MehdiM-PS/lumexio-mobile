<?php

return [
    'api_url' => env('LUMEXIO_API_URL', 'https://lumexio.tech/api/v1'),
    'asset_url' => env('LUMEXIO_ASSET_URL', 'https://lumexio.tech'),
    'timeout' => env('LUMEXIO_TIMEOUT', 30),

    /*
     * How long a GET response is served from cache before a fresh request is
     * made. Balances snappy tab-switching against data freshness; kept short
     * since dashboard/stock figures change frequently.
     */
    'cache_ttl' => (int) env('LUMEXIO_API_CACHE_TTL', 15),

    /*
     * How long an expired GET response is still kept on the device so a
     * screen can paint it instantly while fresh data loads behind it
     * (stale-while-revalidate). Never served past this age.
     */
    'stale_ttl' => (int) env('LUMEXIO_API_STALE_TTL', 86400),
];
