<?php

declare(strict_types=1);

use Lakeview\Sdk\Tests\Support\OpenApiSpec;
use Lakeview\Sdk\Tests\Support\RequestClasses;
use PHPUnit\Framework\Assert;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * openapi/v1.json is a copy of the Lakeview app's spec. The app's pre-push gate runs
 * oasdiff so v1 only ever gains operations and never breaks existing ones. So the SDK
 * can fall behind only by missing a new operation, and this test fails the pre-push
 * gate when it does.
 */

/**
 * @return array<string, array{operationId: string, signature: string}>
 */
function moduleKSpecOperations(): array
{
    /** @var array{paths: array<string, array<string, mixed>>} $spec */
    $spec = OpenApiSpec::spec();

    $operations = [];

    foreach ($spec['paths'] as $path => $methods) {
        foreach ($methods as $method => $operation) {
            if (! is_array($operation) || ! isset($operation['operationId'])) {
                continue;
            }

            $operationId = (string) $operation['operationId'];
            $operations[$operationId] = [
                'operationId' => $operationId,
                'signature' => strtoupper($method).' '.moduleKNormalizePath($path),
            ];
        }
    }

    ksort($operations);

    return $operations;
}

/**
 * The connector's base URL already ends in `/v1`, so it is dropped here.
 */
function moduleKNormalizePath(string $path): string
{
    $path = explode('?', $path)[0];
    $path = preg_replace('#^/v1#', '', $path) ?? $path;
    $path = preg_replace('#\{[^}]+\}#', '{}', $path) ?? $path;
    $path = rtrim($path, '/');

    return $path === '' ? '/' : $path;
}

/**
 * Keyed by FQCN so classes that share a signature are all accounted for.
 *
 * @return array<string, string> FQCN => "METHOD path"
 */
function moduleKSdkSignaturesByClass(): array
{
    $signatures = [];

    foreach (RequestClasses::all() as $fqcn => $method) {
        $reflection = new ReflectionClass($fqcn);

        [$instance, $sentinels] = moduleKInstantiate($reflection);

        $endpoint = $instance->resolveEndpoint();
        foreach ($sentinels as $sentinel) {
            $endpoint = str_replace($sentinel, '{}', $endpoint);
        }

        $signatures[$fqcn] = $method->value.' '.moduleKNormalizePath($endpoint);
    }

    return $signatures;
}

/**
 * @return list<string>
 */
function moduleKImplementedSignatures(): array
{
    return array_values(array_unique(array_values(moduleKSdkSignaturesByClass())));
}

/**
 * Returns the injected placeholders too, so the caller can blank them out of
 * the resolved endpoint.
 *
 * @return array{0: Request, 1: array<int, string>}
 */
function moduleKInstantiate(ReflectionClass $reflection): array
{
    $constructor = $reflection->getConstructor();

    if (! $constructor instanceof ReflectionMethod) {
        /** @var Request $instance */
        $instance = $reflection->newInstance();

        return [$instance, []];
    }

    $args = [];
    $sentinels = [];

    foreach ($constructor->getParameters() as $index => $parameter) {
        $type = $parameter->getType();
        $typeName = $type instanceof ReflectionNamedType ? $type->getName() : null;

        if ($typeName === 'int') {
            $value = 900000001 + $index;
            $args[] = $value;
            $sentinels[] = (string) $value;

            continue;
        }

        // A union type has no single name; such a parameter is a filter, not a path id.
        if ($type instanceof ReflectionUnionType && $parameter->isDefaultValueAvailable()) {
            $args[] = $parameter->getDefaultValue();

            continue;
        }

        if ($typeName === null || $typeName === 'string') {
            $value = '__P'.$index.'__';
            $args[] = $value;
            $sentinels[] = $value;

            continue;
        }

        if ($parameter->isDefaultValueAvailable()) {
            $args[] = $parameter->getDefaultValue();

            continue;
        }

        if ($typeName !== null && enum_exists($typeName) && is_subclass_of($typeName, BackedEnum::class)) {
            $args[] = $typeName::cases()[0];

            continue;
        }

        $args[] = match ($typeName) {
            'float' => 1.0,
            'bool' => false,
            'array' => [],
            default => $parameter->allowsNull() ? null : '__P'.$index.'__',
        };
    }

    /** @var Request $instance */
    $instance = $reflection->newInstanceArgs($args);

    return [$instance, $sentinels];
}

dataset('specOperations', array_map(
    static fn (array $operation): array => [$operation],
    moduleKSpecOperations(),
));

/**
 * A write and its dry-run cost preview send the same method and path. Any other
 * two requests with the same method and path fail as a likely wrong route.
 *
 * @var array<string, list<string>>
 */
const MODULE_K_EXPECTED_SHARED_SIGNATURES = [
    'POST /uploads' => [
        Lakeview\Sdk\Requests\Uploads\CreateUploadSessionRequest::class,
        Lakeview\Sdk\Requests\Uploads\PreviewUploadSessionRequest::class,
    ],
    'POST /videos/{}/caption-translations' => [
        Lakeview\Sdk\Requests\Videos\PreviewCaptionTranslationRequest::class,
        Lakeview\Sdk\Requests\Videos\RequestCaptionTranslationRequest::class,
    ],
    'POST /videos/{}/reprocess' => [
        Lakeview\Sdk\Requests\Videos\PreviewReprocessVideoRequest::class,
        Lakeview\Sdk\Requests\Videos\ReprocessVideoRequest::class,
    ],
    'POST /videos/{}/retranscribe' => [
        Lakeview\Sdk\Requests\Videos\PreviewRetranscribeVideoRequest::class,
        Lakeview\Sdk\Requests\Videos\RetranscribeVideoRequest::class,
    ],
    'POST /videos/{}/retry-failed' => [
        Lakeview\Sdk\Requests\Videos\PreviewRetryFailedVideoRequest::class,
        Lakeview\Sdk\Requests\Videos\RetryFailedVideoRequest::class,
    ],
    'POST /videos/{}/transcribe-anyway' => [
        Lakeview\Sdk\Requests\Videos\PreviewTranscribeVideoAnywayRequest::class,
        Lakeview\Sdk\Requests\Videos\TranscribeVideoAnywayRequest::class,
    ],
];

it('has a Saloon Request class for every operation in the frozen v1 contract', function (array $operation): void {
    Assert::assertContains(
        $operation['signature'],
        moduleKImplementedSignatures(),
        "The frozen openapi/v1.json declares operation `{$operation['operationId']}` ".
        "({$operation['signature']}) but no Saloon Request class resolves to it. Author the ".
        'Request class: additive-only v1 has grown an operation the SDK does not yet cover.'
    );
})->with('specOperations');

it('maps every Saloon Request class to a real operation in the frozen v1 contract', function (): void {
    $specSignatures = array_values(array_map(
        static fn (array $operation): string => $operation['signature'],
        moduleKSpecOperations(),
    ));

    foreach (moduleKSdkSignaturesByClass() as $fqcn => $signature) {
        Assert::assertContains(
            $signature,
            $specSignatures,
            "{$fqcn} resolves to `{$signature}`, which is not an operation in the frozen ".
            'openapi/v1.json. The class points at a method/path the v1 contract does not define.'
        );
    }
});

it('flags any unexpected collision where two Request classes share one operation', function (): void {
    $shared = [];

    foreach (moduleKSdkSignaturesByClass() as $fqcn => $signature) {
        $shared[$signature][] = $fqcn;
    }

    $shared = array_filter($shared, static fn (array $classes): bool => count($classes) > 1);

    foreach ($shared as $signature => $classes) {
        sort($classes);
        $expected = MODULE_K_EXPECTED_SHARED_SIGNATURES[$signature] ?? null;

        Assert::assertNotNull(
            $expected,
            "Two Request classes resolve to `{$signature}` (".implode(', ', $classes).'), but that '.
            'signature is not a declared twin. A class has most likely been misrouted onto an operation '.
            'another class already implements. Fix the endpoint, or declare the pair in '.
            'MODULE_K_EXPECTED_SHARED_SIGNATURES if the sharing is intentional.'
        );

        sort($expected);
        Assert::assertSame(
            $expected,
            $classes,
            "The classes sharing `{$signature}` do not match the declared twin set."
        );
    }

    foreach (MODULE_K_EXPECTED_SHARED_SIGNATURES as $signature => $expected) {
        Assert::assertArrayHasKey(
            $signature,
            $shared,
            "`{$signature}` is declared as a deliberate twin but is no longer shared by two Request ".
            'classes. A twin has been removed or misrouted; update MODULE_K_EXPECTED_SHARED_SIGNATURES.'
        );
    }
});
