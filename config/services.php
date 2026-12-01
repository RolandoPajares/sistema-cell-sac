<?php

$modeloGemini = env('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite';
$baseGemini = rtrim(env('GEMINI_BASE_URL') ?: 'https://generativelanguage.googleapis.com/v1beta', '/');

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

    'ia_local' => [
        'habilitada' => filter_var(env('IA_MODELO_LOCAL', false), FILTER_VALIDATE_BOOL),
    ],

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => $modeloGemini,
        'base_url' => $baseGemini,
        'endpoint' => env('GEMINI_ENDPOINT') ?: $baseGemini.'/models/'.$modeloGemini.':generateContent',
        'ca_bundle' => env('GEMINI_CA_BUNDLE'),
        'enabled' => filter_var(env('IA_HABILITADA', false), FILTER_VALIDATE_BOOL),
        'public_enabled' => filter_var(env('IA_PUBLICA_HABILITADA', false), FILTER_VALIDATE_BOOL),
        'private_enabled' => filter_var(env('IA_PRIVADA_HABILITADA', false), FILTER_VALIDATE_BOOL),
        'confidential_data' => filter_var(env('IA_DATOS_CONFIDENCIALES', false), FILTER_VALIDATE_BOOL),
        'connect_timeout' => (int) env('GEMINI_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('GEMINI_TIMEOUT', 12),
    ],

];
