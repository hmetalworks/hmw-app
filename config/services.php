<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Stap 2e: klik op een ordernummer bij Materiaalprijzen = zoeken in SharePoint (orderbevestigingen van Fisher en MCB).
    'sharepoint' => [
        'zoeken' => env('SHAREPOINT_ZOEK_URL', 'https://haanmetal.sharepoint.com/sites/algemeen/_layouts/15/search.aspx/siteall?q='),
    ],

    // Stap 2d: offertes versturen via Microsoft 365 (Graph), vanaf info@. Geheimen alleen in .env.
    'microsoft' => [
        'tenant' => env('MS_TENANT_ID'),
        'client_id' => env('MS_CLIENT_ID'),
        'client_secret' => env('MS_CLIENT_SECRET'),
        'afzender' => env('MS_AFZENDER', 'info@h-metalworks.nl'),
        // Buiten productie gaat élke mail hierheen in plaats van naar de klant (testsite heeft echte klantgegevens).
        'test_aan' => env('MAIL_TEST_AAN'),
        'testmodus' => env('APP_ENV', 'production') !== 'production',
    ],

];
