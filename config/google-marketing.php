<?php

return [
    // Settings > Integrations signs in with this OAuth client. Its redirect
    // URI defaults to the dashboard's /settings/integrations/google/callback.
    'oauth' => [
        'client_id' => env('GOOGLE_OAUTH_CLIENT_ID', env('GOOGLE_ADS_CLIENT_ID')),
        'client_secret' => env('GOOGLE_OAUTH_CLIENT_SECRET', env('GOOGLE_ADS_CLIENT_SECRET')),
        'redirect_uri' => env('GOOGLE_OAUTH_REDIRECT_URI'),
    ],

    // Fallbacks, used only while a source has no account connected in Settings.
    'gsc' => [
        'service_account_path' => env('GSC_SERVICE_ACCOUNT_PATH'),
        'site_url' => env('GSC_SITE_URL'),
    ],
    'ads' => [
        'client_id' => env('GOOGLE_ADS_CLIENT_ID'),
        'client_secret' => env('GOOGLE_ADS_CLIENT_SECRET'),
        'refresh_token' => env('GOOGLE_ADS_REFRESH_TOKEN'),
        'developer_token' => env('GOOGLE_ADS_DEVELOPER_TOKEN'),
        'customer_id' => env('GOOGLE_ADS_CUSTOMER_ID'),
        'login_customer_id' => env('GOOGLE_ADS_LOGIN_CUSTOMER_ID'),

        // Read Google Ads from BigQuery instead of the Google Ads API, from the
        // tables a BigQuery Data Transfer writes (ads_*_<GOOGLE_ADS_CUSTOMER_ID>).
        // Used when no Ads account is connected in Settings; needs no API access.
        'bigquery' => [
            'credentials_path' => env('GOOGLE_ADS_BIGQUERY_CREDENTIALS'),
            'project' => env('GOOGLE_ADS_BIGQUERY_PROJECT'),
            'dataset' => env('GOOGLE_ADS_BIGQUERY_DATASET', 'raw_google_ads'),
            'location' => env('GOOGLE_ADS_BIGQUERY_LOCATION'),
        ],
    ],
];
