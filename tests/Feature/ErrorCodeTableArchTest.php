<?php

declare(strict_types=1);

use Lakeview\Sdk\Exceptions\ApiExceptionFactory;
use Lakeview\Sdk\Tests\Support\OpenApiSpec;

/**
 * Every error code the spec lists needs a row in the SDK's error-code table. A code
 * without one reaches callers as UnknownApiException, which no caller can catch by
 * kind, and nothing else fails when Lakeview adds a code.
 */
it('maps exactly the error codes the spec lists', function (): void {
    $specCodes = OpenApiSpec::node([
        'components', 'schemas', 'ApiError', 'properties', 'errors', 'items', 'properties', 'code',
    ])['enum'];

    $tableCodes = array_keys(new ReflectionClassConstant(ApiExceptionFactory::class, 'CODE_MAP')->getValue());

    expect(array_values(array_diff($specCodes, $tableCodes)))->toBe([], 'Spec error codes with no row in the error-code table.')
        ->and(array_values(array_diff($tableCodes, $specCodes)))->toBe([], 'Error-code table rows for codes the spec does not list.');
});
