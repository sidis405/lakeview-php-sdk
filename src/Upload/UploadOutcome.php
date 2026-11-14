<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Upload;

/** When paused, `$parts` covers only the parts done so far and is not ready for finalize. */
class UploadOutcome
{
    /** @param  list<array{part_number: int, etag: string}>  $parts */
    public function __construct(
        public readonly array $parts,
        public readonly bool $paused,
    ) {}
}
