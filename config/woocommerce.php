<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Direct WooCommerce sync (read only)
    |--------------------------------------------------------------------------
    |
    | When WC_DB_HOST is set, `php artisan woo:sync` (scheduled every 15
    | minutes) reads new and changed orders and subscriptions straight from the
    | store's database, using the same queries as database/export/*.sql. The
    | connection itself is `woocommerce` in config/database.php. CSV upload
    | keeps working as a fallback.
    |
    */

    'enabled' => (filled(env('WC_DB_HOST')) && filled(env('WC_DB_NAME')))
        || (filled(env('WC_API_URL')) && filled(env('WC_API_KEY')) && filled(env('WC_API_SECRET'))),

    /*
    | The REST API alternative: no database access needed, only a READ-only
    | key from WooCommerce → Settings → Advanced → REST API. Used whenever
    | WC_API_URL is set; the database settings above are then ignored.
    */
    'api' => [
        'url' => env('WC_API_URL'),
        'key' => env('WC_API_KEY'),
        'secret' => env('WC_API_SECRET'),
        // Send the key as query parameters when the host strips the
        // Authorization header (common on LiteSpeed).
        'query_auth' => (bool) env('WC_API_QUERY_AUTH', false),
    ],

    'table_prefix' => env('WC_TABLE_PREFIX', 'wp_'),

    // Re-read rows updated this many seconds before the last sync, so a row
    // committed while the previous sync was running is not missed.
    'overlap_seconds' => 300,

];
