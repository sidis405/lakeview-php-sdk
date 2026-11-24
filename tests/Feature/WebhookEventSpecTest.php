<?php

declare(strict_types=1);

use Lakeview\Sdk\Tests\Support\OpenApiSpec;
use Lakeview\Sdk\WebhookEvent;

it('names every webhook event the spec lets an endpoint subscribe to', function (): void {
    $subscriptions = OpenApiSpec::node(['components', 'schemas', 'WebhookEndpointData', 'properties', 'subscriptions', 'items', 'enum']);
    $events = array_values(array_filter($subscriptions, fn (string $name): bool => ! str_contains($name, '*')));

    $constants = new ReflectionClass(WebhookEvent::class)->getConstants();

    expect($events)->not->toBeEmpty()
        ->and(array_values($constants))->toBe($events)
        ->and(array_keys($constants))->toBe(array_map(fn (string $name): string => strtoupper(str_replace('.', '_', $name)), $events));
});
