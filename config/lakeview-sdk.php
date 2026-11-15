<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Base URL
    |--------------------------------------------------------------------------
    |
    | The base URL of the Lakeview public API, version included. Every request
    | path is relative to it, so the API version is set here and nowhere else.
    |
    */

    'base_url' => env('LAKEVIEW_SDK_BASE_URL', 'https://withlakeview.com/api/v1'),

    /*
    |--------------------------------------------------------------------------
    | API Token
    |--------------------------------------------------------------------------
    |
    | The API Token, sent as a Bearer token on every request. Left null, requests
    | go out without one and the API answers 401.
    |
    */

    'token' => env('LAKEVIEW_SDK_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Retry Posture
    |--------------------------------------------------------------------------
    |
    | `tries` is how many attempts to make in total, and `interval` is the
    | first wait between them in milliseconds. The wait doubles after each
    | failed attempt, and a Retry-After delay from the server is added on top.
    |
    | A dropped connection is always retried. So is any error whose body sets
    | `meta.retryable` to true. A body without that flag is retried only on a
    | 429 or 5xx.
    |
    */

    'retry' => [
        'tries' => (int) env('LAKEVIEW_SDK_RETRY_TRIES', 3),
        'interval' => (int) env('LAKEVIEW_SDK_RETRY_INTERVAL', 250),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Verification
    |--------------------------------------------------------------------------
    |
    | The signing secret the VerifyWebhookSignature middleware checks incoming
    | Lakeview webhooks against. Lakeview sends
    | hash_hmac('sha256', $rawBody, $secret) in a `Signature` header.
    |
    | To rotate, set a list ['new', 'old']: deliveries queued before the
    | rotation still carry the old signature. Remove the old secret once
    | those deliveries have stopped arriving.
    |
    */

    'webhook' => [
        'secret' => env('LAKEVIEW_SDK_WEBHOOK_SECRET'),
    ],

];
