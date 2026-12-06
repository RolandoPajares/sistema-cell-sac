<?php

return [

    'development_vite_enabled' => in_array(env('APP_ENV', 'production'), ['local', 'development'], true),

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    |
    | The application still uses inline styles and a small number of inline
    | scripts in existing views. Keep those sources explicit while blocking
    | executable objects, unexpected frames, and non-application submissions.
    |
    */

    'content_security_policy' => env('SECURITY_CONTENT_SECURITY_POLICY') ?: (function (): string {
        $developmentSources = in_array(env('APP_ENV', 'production'), ['local', 'development'], true)
            ? [
                'http://localhost:5173',
                'https://localhost:5173',
            ]
            : [];

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "script-src 'self' ".implode(' ', $developmentSources),
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data:",
            "connect-src 'self' ".implode(' ', array_merge($developmentSources, array_map(
                static fn (string $source): string => str_replace(['http://', 'https://'], ['ws://', 'wss://'], $source),
                $developmentSources,
            ))),
            "frame-src 'self' https://www.google.com",
            "manifest-src 'self'",
        ]);
    })(),

    'content_security_policy_report_only' => (bool) env('SECURITY_CSP_REPORT_ONLY', false),

];
