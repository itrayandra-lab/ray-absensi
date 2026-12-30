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

    // Kompensa (payroll): assertion RS256 ditukar employee access token, lihat App\Services\KompensaClient.
    // KOMPENSA_API_KEY & HUMORA_PRIVATE_KEY_* adalah secret: hanya di .env server, tidak masuk git.
    'kompensa' => [
        'base_url' => env('KOMPENSA_BASE_URL', 'https://kompensa-dev.rafsha.id'),
        'api_key' => env('KOMPENSA_API_KEY'),
        'assertion_issuer' => env('HUMORA_ASSERTION_ISSUER', 'https://humora.rayandra.com'),
        'assertion_audience' => env('HUMORA_ASSERTION_AUDIENCE', 'kompensa-api'),
        'assertion_key_id' => env('HUMORA_ASSERTION_KEY_ID', 'humora-assertion-1'),
        'private_key_path' => env('HUMORA_PRIVATE_KEY_PATH'),
        'private_key_passphrase' => env('HUMORA_PRIVATE_KEY_PASSPHRASE'),
    ],

    // WAHA (gateway WhatsApp): OTP verifikasi nomor karyawan. API key hanya di .env server.
    'waha' => [
        'base_url' => env('WAHA_BASE_URL', 'https://wa.raycorpgroup.com'),
        'api_key' => env('WAHA_API_KEY'),
        'session' => env('WAHA_SESSION', 'raynotif'),
    ],

    'ssoraycorp' => [
        'issuer' => env('SSO_ISSUER', 'https://sso.rayandra.com'),
        'client_id' => env('SSO_CLIENT_ID'),
        'client_secret' => env('SSO_CLIENT_SECRET'),
        'redirect_uri' => env('SSO_REDIRECT_URI', env('APP_URL').'/auth/sso/callback'),
        // CREATE USER via POST /api/users (lihat App\Services\SsoUserService).
        // SSO_API_* hanya di .env server, fallback ke client OIDC di atas bila kosong.
        'api_base_url' => env('SSO_BASE_URL', env('SSO_ISSUER')),
        'api_client_id' => env('SSO_API_CLIENT_ID', env('SSO_CLIENT_ID')),
        'api_client_secret' => env('SSO_API_CLIENT_SECRET', env('SSO_CLIENT_SECRET')),
    ],

];
