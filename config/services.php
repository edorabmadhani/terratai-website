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

    // Login anggota (Socialite). Kosong = tombol "Masuk dengan Google" dinonaktifkan.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    // PWT AI: admin API Token Manager untuk membuat/mencabut kunci gateway anggota.
    // Token = token akun layanan (php artisan atm:service-token di server Token Manager).
    'pwt_ai' => [
        'url' => rtrim((string) env('PWT_AI_ATM_URL', 'https://gateway.example.com'), '/'),
        'token' => env('PWT_AI_ATM_TOKEN'),
        'project' => (int) env('PWT_AI_ATM_PROJECT', 2),
    ],

];
