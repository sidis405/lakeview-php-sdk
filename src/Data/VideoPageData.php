<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * One page of the video list, newest first, for a picker that shows a page at a time.
 * `page` counts from 1; there are `lastPage` pages and `total` videos in all, of which
 * `readyTotal` can play now.
 */
final readonly class VideoPageData
{
    use SerializesToArray;

    /** @param  list<VideoData>  $videos */
    public function __construct(
        public array $videos,
        public int $page,
        public int $lastPage,
        public int $total,
        public int $readyTotal = 0,
    ) {}
}
