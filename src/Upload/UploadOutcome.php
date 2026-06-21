<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Upload;

/**
 * The result of uploading a plan's parts.
 *
 * `$parts` is the full manifest (already-stored parts merged with newly
 * uploaded ones, sorted by part number) ready for finalize. `$paused` is true
 * when the caller's progress callback paused the run before every part was
 * uploaded, in which case `$parts` covers only the parts done so far.
 */
class UploadOutcome
{
    /**
     * @param  list<array{part_number: int, etag: string}>  $parts
     */
    public function __construct(
        public readonly array $parts,
        public readonly bool $paused,
    ) {}
}
