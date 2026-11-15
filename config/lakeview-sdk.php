<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Base URL
    |--------------------------------------------------------------------------
    |
    | The versioned base URL of the Lakeview public API. Every request the SDK
    | sends is resolved relative to this, so the version is pinned in one place.
    |
    */

    'base_url' => env('LAKEVIEW_SDK_BASE_URL', 'https://withlakeview.com/api/v1'),

    /*
    |--------------------------------------------------------------------------
    | API Token
    |--------------------------------------------------------------------------
    |
    | The Sanctum personal access token presented as a Bearer credential. Leave
    | null to send unauthenticated (the API will respond 401).
    |
    */

    'token' => env('LAKEVIEW_SDK_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Retry Posture
    |--------------------------------------------------------------------------
    |
    | How many times to retry a transient failure (transport faults, 429, 5xx)
    | and how long to wait, in milliseconds, between attempts. The connector
    | applies exponential backoff on top of this interval.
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
    | The signing secret used by the VerifyWebhookSignature middleware to
    | authenticate inbound Lakeview webhook requests. Lakeview computes
    | hash_hmac('sha256', $rawBody, $secret) and stamps it in a `Signature`
    | header; this value is what the middleware checks against.
    |
    | To rotate, set a list ['new', 'old']: deliveries queued before the
    | rotation still carry the old signature. Remove the old secret once
    | those retries have drained.
    |
    */

    'webhook' => [
        'secret' => env('LAKEVIEW_SDK_WEBHOOK_SECRET'),
    ],

];
