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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

'ghl' => [
 'base_url' => env('GHL_BASE_URL', 'https://services.leadconnectorhq.com'),
  'version' => env('GHL_API_VERSION', '2021-07-28'),
  'client_id' => env('GHL_OAUTH_CLIENT_ID'),
  'client_secret' => env('GHL_OAUTH_CLIENT_SECRET'),
  'redirect_uri' => env('GHL_OAUTH_REDIRECT_URI'),
  'app_id'       => env('GHL_APP_ID'),
  'install_url' => env('GHL_INSTALL_URL'),
  'snapshot_url' => env('SNAPSHOT_URL'),
  'projected_schema' => env('GHL_PROJECTED_SCHEMA', 'custom_objects.projected_payments'),

  ],
'cashflow' => [
    'demo_agency_id' => env('DEMO_AGENCY_ID'),
],

];
