<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Catch_\ThrowWithPreviousExceptionRector;
use Rector\Config\RectorConfig;

// The system temp dir is shared by every checkout, so a cache there can point at a deleted one.
$containerCacheDirectory = __DIR__.'/.cache/rector-container';
// Rector refuses a container cache directory that does not exist yet.
if (! is_dir($containerCacheDirectory)) {
    mkdir($containerCacheDirectory, 0777, true);
}

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withSkip([
        // Chaining the Guzzle exception as `previous` would carry the full presigned URL, credential included.
        ThrowWithPreviousExceptionRector::class,
    ])
    ->withPhpSets()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        earlyReturn: true,
    )
    ->withCache(
        cacheDirectory: __DIR__.'/.cache/rector',
        containerCacheDirectory: $containerCacheDirectory,
    );
