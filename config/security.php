<?php

/*
 | HTTP security headers sent with every web response (App\Http\Middleware\SecurityHeaders).
 | Override per environment in .env where an env() key is shown.
 */
return [

    // Sent as-is. Set a value to null to leave that header out.
    'headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => env('SECURITY_REFERRER_POLICY', 'strict-origin-when-cross-origin'),
        'Permissions-Policy' => env('SECURITY_PERMISSIONS_POLICY', 'camera=(), microphone=(), geolocation=()'),
    ],

    // Strict-Transport-Security, sent on https requests only. Empty = not sent.
    'hsts' => env('SECURITY_HSTS', 'max-age=31536000; includeSubDomains'),

    // Other sites allowed to show this site in an iframe (space-separated origins), e.g.
    // ALLOW_FRAMING_FROM="https://portfolio.example.com https://www.portfolio.example.com". Empty = this site only.
    // With a list, "Content-Security-Policy: frame-ancestors 'self' …" is sent and X-Frame-Options is left out
    // (it cannot name other sites); without one, both allow this site only.
    'allow_framing_from' => env('ALLOW_FRAMING_FROM', ''),
];
