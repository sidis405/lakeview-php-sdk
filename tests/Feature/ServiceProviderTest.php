<?php

declare(strict_types=1);

use Lakeview\Sdk\Lakeview;

it('wires the connector base URL from config', function (): void {
    config()->set('lakeview-sdk.base_url', 'https://example.test/api/v1');

    // Rebind so the singleton picks up the overridden config.
    app()->forgetInstance(Lakeview::class);

    $connector = app(Lakeview::class)->connector();

    expect($connector->resolveBaseUrl())->toBe('https://example.test/api/v1');
});
