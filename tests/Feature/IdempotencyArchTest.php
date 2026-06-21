<?php

declare(strict_types=1);

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use PHPUnit\Framework\Assert;
use Saloon\Enums\Method;

/**
 * Discover every concrete Saloon Request class shipped under src/Requests and derive
 * its fully-qualified class name from the path under the Lakeview\Sdk\Requests namespace.
 *
 * @return array<string, string> map of relative label => FQCN
 */
function discoverRequestClasses(): array
{
    $root = dirname(__DIR__, 2).'/src/Requests';
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );

    $classes = [];

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $relative = substr($file->getPathname(), strlen($root) + 1, -strlen('.php'));
        $fqcn = 'Lakeview\\Sdk\\Requests\\'.str_replace('/', '\\', $relative);

        $reflection = new ReflectionClass($fqcn);

        if ($reflection->isAbstract() || $reflection->isInterface() || $reflection->isTrait()) {
            continue;
        }

        $classes[$relative] = $fqcn;
    }

    return $classes;
}

/**
 * Read a request's default HTTP method without instantiating it. Some requests have
 * required constructor arguments, so reflection over the default property value is the
 * only safe way to inspect them.
 */
function requestMethod(string $fqcn): Method
{
    return (new ReflectionClass($fqcn))->getDefaultProperties()['method'];
}

dataset('requestClasses', discoverRequestClasses());

it('guards that every mutating request carries an idempotency key', function (string $fqcn): void {
    $mutating = [Method::POST, Method::PUT, Method::PATCH, Method::DELETE];

    if (! in_array(requestMethod($fqcn), $mutating, true)) {
        expect(true)->toBeTrue();

        return;
    }

    Assert::assertContains(
        HasIdempotencyKey::class,
        class_uses_recursive($fqcn),
        "{$fqcn} is a mutating request but does not use the HasIdempotencyKey trait. ".
        'Every POST/PUT/PATCH/DELETE request must stamp an Idempotency-Key.'
    );
})->with('requestClasses');

it('keeps read requests free of the idempotency key trait', function (string $fqcn): void {
    if (requestMethod($fqcn) !== Method::GET) {
        expect(true)->toBeTrue();

        return;
    }

    Assert::assertNotContains(
        HasIdempotencyKey::class,
        class_uses_recursive($fqcn),
        "{$fqcn} is a GET request and must not carry the HasIdempotencyKey trait."
    );
})->with('requestClasses');
