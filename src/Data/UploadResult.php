<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A paused run has a null `$video`; continue it with `uploads()->resume()`.
 */
class UploadResult
{
    use SerializesToArray;

    public function __construct(
        public readonly UploadSessionData $session,
        public readonly ?VideoData $video,
        public readonly bool $paused,
    ) {}

    public function isComplete(): bool
    {
        return $this->video instanceof VideoData;
    }
}
