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
    
    'google' => [
    'client_id' => env('GOOGLE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI'),
    ],
    
    'stripe' => [
    'key' => env('STRIPE_KEY'),
    'secret' => env('STRIPE_SECRET'),
    ],
    
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
    ],
    
    'agora' => [
        'app_id' => env('AGORA_APP_ID', ''),
        'app_certificate' => env('AGORA_APP_CERTIFICATE', ''),
    ],

    'massachusetts_license' => [
        'source' => env('MASSACHUSETTS_LICENSE_SOURCE', \App\Services\MassachusettsLicensingApiSource::class),
        'endpoint_url' => env('MASSACHUSETTS_PHYSICIAN_SEARCH_URL', 'https://api.medboard.mass.gov/api-public/search'),
    ],

    'gmc_uk' => [
        'source' => env('GMC_UK_SOURCE', \App\Services\GmcUkHtmlSource::class),
        'search_url' => env('GMC_UK_SEARCH_URL', 'https://www.gmc-uk.org/registrants'),
        'cookie' => env('REQUEST_COOKIE', ''),
    ],

    'faxage' => [
        'enabled' => filter_var(env('FAXAGE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'sandbox' => filter_var(env('FAXAGE_SANDBOX', true), FILTER_VALIDATE_BOOLEAN),
        'endpoint' => env('FAXAGE_ENDPOINT', 'https://api.faxage.com/httpsfax.php'),
        'username' => env('FAXAGE_USERNAME', ''),
        'company' => env('FAXAGE_COMPANY', ''),
        'password' => env('FAXAGE_PASSWORD', ''),
        'caller_id' => env('FAXAGE_CALLER_ID', ''),
        'notify_url' => env('FAXAGE_NOTIFY_URL', ''),
        'webhook_secret' => env('FAXAGE_WEBHOOK_SECRET', ''),
        'timeout' => (int) env('FAXAGE_TIMEOUT', 30),
    ],
];
