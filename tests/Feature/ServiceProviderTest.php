<?php

declare(strict_types=1);

use Lakeview\Sdk\Facades\Lakeview as LakeviewFacade;
use Lakeview\Sdk\Lakeview;
use Lakeview\Sdk\LakeviewConnector;

it('boots the service provider and resolves the connector factory', function (): void {
    $factory = app(Lakeview::class);

    expect($factory)->toBeInstanceOf(Lakeview::class)
        ->and($factory->connector())->toBeInstanceOf(LakeviewConnector::class);
});

it('wires the connector base URL from config', function (): void {
    config()->set('lakeview-sdk.base_url', 'https://example.test/api/v1');

    // Rebind so the singleton picks up the overridden config.
    app()->forgetInstance(Lakeview::class);

    $connector = app(Lakeview::class)->connector();

    expect($connector->resolveBaseUrl())->toBe('https://example.test/api/v1');
});

it('resolves the connector through the Lakeview facade', function (): void {
    expect(LakeviewFacade::connector())->toBeInstanceOf(LakeviewConnector::class);
});
