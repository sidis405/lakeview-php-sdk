<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Lakeview\Sdk\Data\VideoTotalsData;
use Lakeview\Sdk\Data\ViewerRowData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Videos\GetVideoTotalsRequest;
use Lakeview\Sdk\Requests\Videos\ListVideoViewersRequest;

/** @internal */
trait ReadsVideoStats
{
    /**
     * Walks every cursor page into one list. Use the time of the last read as
     * `$changedSince` (ISO 8601) to fetch rows changed by the nightly count.
     *
     * @return list<ViewerRowData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function viewers(string $videoId, ?string $viewerRef = null, ?string $changedSince = null): array
    {
        return $this->sendForAllCursorPages(
            fn (): ListVideoViewersRequest => new ListVideoViewersRequest($videoId, $viewerRef, $changedSince));
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function totals(string $videoId): VideoTotalsData
    {
        return $this->sendFor(new GetVideoTotalsRequest($videoId));
    }
}
