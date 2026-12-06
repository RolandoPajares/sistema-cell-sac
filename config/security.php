<?php

return [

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

    'content_security_policy' => env(
        'SECURITY_CONTENT_SECURITY_POLICY',
        implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "script-src 'self' 'unsafe-inline' http://localhost:5173 https://localhost:5173",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data:",
            "connect-src 'self' http://localhost:5173 https://localhost:5173 ws://localhost:5173 wss://localhost:5173",
            "frame-src 'self' https://www.google.com",
            "manifest-src 'self'",
        ]),
    ),

    'content_security_policy_report_only' => (bool) env('SECURITY_CSP_REPORT_ONLY', false),

];
