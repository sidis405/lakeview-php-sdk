<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Tests\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * The concrete requests under src/Requests, found once for every arch test
 * that has to hold for all of them.
 */
final class RequestClasses
{
    /** @var array<class-string<Request>, Method>|null */
    private static ?array $classes = null;

    /**
     * Some requests have required constructor arguments, so the method is read
     * from the default property value instead of an instance.
     *
     * @return array<class-string<Request>, Method> FQCN => HTTP method
     */
    public static function all(): array
    {
        if (self::$classes !== null) {
            return self::$classes;
        }

        $root = dirname(__DIR__, 2).'/src/Requests';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        $classes = [];

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = substr((string) $file->getPathname(), strlen($root) + 1, -strlen('.php'));
            $fqcn = 'Lakeview\\Sdk\\Requests\\'.str_replace('/', '\\', $relative);

            if (! class_exists($fqcn)) {
                continue;
            }

            $reflection = new ReflectionClass($fqcn);

            if ($reflection->isAbstract() || ! $reflection->isSubclassOf(Request::class)) {
                continue;
            }

            /** @var Method $method */
            $method = $reflection->getDefaultProperties()['method'];
            $classes[$fqcn] = $method;
        }

        ksort($classes);

        return self::$classes = $classes;
    }

    /**
     * @param  list<Method>  $methods
     * @return array<string, array{class-string<Request>}> short name => [FQCN]
     */
    public static function dataset(array $methods): array
    {
        $rows = [];

        foreach (self::all() as $fqcn => $method) {
            if (in_array($method, $methods, true)) {
                $rows[substr($fqcn, strlen('Lakeview\\Sdk\\Requests\\'))] = [$fqcn];
            }
        }

        return $rows;
    }
}
