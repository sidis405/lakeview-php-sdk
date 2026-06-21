<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

use RuntimeException;

/**
 * Thrown when a manifest object key would escape the download destination
 * directory — empty key, absolute path, Windows drive specifier, `..` segment,
 * or a path that resolves outside the canonical base after symlink expansion.
 */
class UnsafeExportKeyException extends RuntimeException {}
