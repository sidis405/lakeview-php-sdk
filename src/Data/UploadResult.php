<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * The terminal result of an upload run.
 *
 * On a completed upload `$video` holds the created {@see VideoData} and
 * `$paused` is false. When the caller's progress callback paused the run,
 * `$video` is null and `$paused` is true — the session can be continued later
 * via `uploads()->resume()`.
 */
class UploadResult extends Data
{
    public function __construct(
        public readonly UploadSessionData $session,
        public readonly ?VideoData $video,
        public readonly bool $paused,
    ) {}

    /**
     * The upload reached finalize and produced a Video.
     */
    public function isComplete(): bool
    {
        return $this->video !== null;
    }
}
