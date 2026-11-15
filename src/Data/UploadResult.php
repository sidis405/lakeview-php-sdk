<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A paused run has a null `$video`; continue it with `uploads()->resume()`.
 */
final readonly class UploadResult
{
    use SerializesToArray;

    public function __construct(
        public UploadSessionData $session,
        public ?VideoData $video,
        public bool $paused,
    ) {}

    public function isComplete(): bool
    {
        return $this->video instanceof VideoData;
    }
}
