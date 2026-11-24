<?php

declare(strict_types=1);

use Lakeview\Sdk\Enums\OperationStatus;
use Lakeview\Sdk\Tests\Support\OpenApiSpec;

it('has one case for every Operation status in the spec', function (string $schema): void {
    $statuses = OpenApiSpec::node(['components', 'schemas', $schema, 'properties', 'attributes', 'properties', 'status', 'enum']);

    expect(array_column(OperationStatus::cases(), 'value'))->toBe($statuses);
})->with(['OperationResource', 'ExportOperationResource', 'ImportOperationResource']);
