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

    'mercado_pago' => [
        'enabled' => env('MERCADO_PAGO_HABILITADO', false),
        'allow_hosted_test' => env('MERCADO_PAGO_PRUEBAS_EN_SERVIDOR', false),
        'access_token' => env('MERCADO_PAGO_ACCESS_TOKEN'),
        'webhook_secret' => env('MERCADO_PAGO_WEBHOOK_SECRET'),
    ],

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.8-flash'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        // Si no se pone GEMINI_ENDPOINT se arma solo con el modelo, asi al cambiar GEMINI_MODEL no hay que tocar nada mas.
        'endpoint' => env('GEMINI_ENDPOINT') ?: rtrim((string) env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'), '/')
            .'/models/'.env('GEMINI_MODEL', 'gemini-3.8-flash').':generateContent',
        'enabled' => filter_var(env('IA_HABILITADA', false), FILTER_VALIDATE_BOOL),
        'public_enabled' => filter_var(env('IA_PUBLICA_HABILITADA', false), FILTER_VALIDATE_BOOL),
        'private_enabled' => filter_var(env('IA_PRIVADA_HABILITADA', false), FILTER_VALIDATE_BOOL),
        'confidential_data' => filter_var(env('IA_DATOS_CONFIDENCIALES', false), FILTER_VALIDATE_BOOL),
        'connect_timeout' => (int) env('GEMINI_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('GEMINI_TIMEOUT', 12),
    ],

];
