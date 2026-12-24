<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
    ],

    'openai' => [
        'key' => env('OPENAI_API_KEY'),
    ],

    'serper' => [
        'key' => env('SERPER_API_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'auth_mode' => env('GOOGLE_AUTH_MODE', 'service_account'),
        'credentials_path' => env('GOOGLE_APPLICATION_CREDENTIALS'),
        'oauth_credentials_path' => env('GOOGLE_OAUTH_CREDENTIALS_PATH'),
        'ga4_property_id' => env('GA4_PROPERTY_ID'),
        'search_console_site_url' => env('SEARCH_CONSOLE_SITE_URL'),
        'reporting_enabled' => env('GOOGLE_REPORTING_ENABLED', false),
        'ga4_measurement_id' => env('GA4_MEASUREMENT_ID'),
        'ga4_api_secret' => env('GA4_API_SECRET'),
        'ga4_measurement_enabled' => env('GA4_MEASUREMENT_ENABLED', false),
        'allow_non_production_measurement' => env('GA4_ALLOW_NON_PRODUCTION_EVENTS', false),
    ],

    'meta_capi' => [
        'enabled' => env('META_CAPI_ENABLED', false),
        'purchase_enabled' => env('META_CAPI_PURCHASE_ENABLED', false),
        'pixel_id' => env('META_PIXEL_ID', '1391039476332850'),
        'access_token' => env('META_CAPI_ACCESS_TOKEN'),
        'test_event_code' => env('META_CAPI_TEST_EVENT_CODE'),
        'test_session_token' => env('META_CAPI_TEST_SESSION_TOKEN'),
        'graph_api_version' => env('META_GRAPH_API_VERSION', 'v27.0'),
    ],

];
