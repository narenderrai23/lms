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
        'token' => env('POSTMARK_TOKEN'),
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
    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT'),
    ],

    'github' => [
        'client_id' => env('GITHUB_CLIENT_ID'),
        'client_secret' => env('GITHUB_CLIENT_SECRET'),
        'redirect' => env('GITHUB_REDIRECT'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT'),
    ],

    // Shared static key the external billing portal uses to call the LMS API
    // (routes/api.php). Keep it secret; rotate by changing BILLING_API_KEY.
    'billing' => [
        'api_key' => env('BILLING_API_KEY'),
    ],

    'sms' => [
        'url' => env('SMS_API_URL'),
        'username' => env('SMS_USERNAME'),
        'password' => env('SMS_PASSWORD'),
        'sender' => env('SMS_SENDER'),
        'accusage' => env('SMS_ACCUSAGE'),
    ],

    // WhatsApp delivery for the "sms" login-OTP channel, via Interakt's
    // template message API. login_otp_template must be an Interakt template
    // approved to take [code] as its sole body value.
    'interakt' => [
        'api_key' => env('INTERAKT_API_KEY'),
        'login_otp_template' => env('INTERAKT_LOGIN_OTP_TEMPLATE'),
        'default_country_code' => env('INTERAKT_DEFAULT_COUNTRY_CODE', '91'),
    ],
];
