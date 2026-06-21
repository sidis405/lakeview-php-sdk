# Lakeview PHP SDK

Hand-written PHP SDK for the [Lakeview](https://withlakeview.com) `/api/v1` surface, built on [Saloon v4](https://docs.saloon.dev).

Composer package: `lakeview/laravel-sdk` (MIT).

> Status: tracer-bullet scaffold. Module A (the Saloon transport boundary) and Module J (the Laravel integration). One typed read call proven end to end against a live Sanctum token.

## Webhook verification

Lakeview signs every outbound webhook with HMAC-SHA256 over the raw request body and sends the digest in a `Signature` header. The SDK ships a Laravel middleware so consumers never hand-roll that validation.

Configure your signing secret (the value shown when you create or rotate the webhook endpoint):

```dotenv
LAKEVIEW_SDK_WEBHOOK_SECRET=whsec_your_endpoint_secret
```

Apply the `lakeview.webhook` middleware alias to the route that receives Lakeview webhooks:

```php
Route::post('/webhooks/lakeview', HandleLakeviewWebhook::class)
    ->middleware('lakeview.webhook');
```

The middleware recomputes the expected signature under the configured secret, compares it with `hash_equals` (constant time), and aborts with `403` when the `Signature` header is missing, the secret is unset, or the digest does not match. Rotating `LAKEVIEW_SDK_WEBHOOK_SECRET` takes effect on the next request, so signatures produced under the previous secret stop being accepted immediately.
