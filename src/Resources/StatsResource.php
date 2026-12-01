<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\DailyRowData;
use Lakeview\Sdk\Data\LiveRowData;
use Lakeview\Sdk\Data\VideoTotalsData;
use Lakeview\Sdk\Data\ViewerRowData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\ListPagingException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\Stats\ListDailyRowsRequest;
use Lakeview\Sdk\Requests\Stats\ListLiveRowsRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoTotalsRequest;
use Lakeview\Sdk\Requests\Videos\ListVideoViewersRequest;
use Saloon\Http\BaseResource;

class StatsResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * Every Daily Row for a range of finished UTC days (`$from` and `$to` as
     * `YYYY-MM-DD`), or every one that changed after `$changedSince` (ISO 8601).
     * Today's row never comes back, and a late watch can change a row up to 2 days
     * after its day, so a nightly job passes the time of its last read. Walks every
     * cursor page into one list.
     *
     * @return list<DailyRowData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     * @throws ListPagingException When the list's paging fields would never let the walk finish: an empty or repeated cursor, or a page with no items before the last page.
     */
    public function dailyRows(?string $from = null, ?string $to = null, ?string $changedSince = null): array
    {
        return $this->sendForAllCursorPages(
            fn (): ListDailyRowsRequest => new ListDailyRowsRequest($from, $to, $changedSince));
    }

    /**
     * Every Live Row for a range of finished UTC days (`$from` and `$to` as
     * `YYYY-MM-DD`), or every one that changed after `$changedSince` (ISO 8601),
     * for all Live Streams or only `$liveStreamId`. Today's row never comes back.
     * A row can still change after its day, so a nightly job passes the time of its
     * last read as `$changedSince`. Walks every cursor page into one list.
     *
     * @return list<LiveRowData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     * @throws ListPagingException When the list's paging fields would never let the walk finish: an empty or repeated cursor, or a page with no items before the last page.
     */
    public function liveRows(?string $from = null, ?string $to = null, ?string $changedSince = null, ?string $liveStreamId = null): array
    {
        return $this->sendForAllCursorPages(
            fn (): ListLiveRowsRequest => new ListLiveRowsRequest($from, $to, $changedSince, $liveStreamId));
    }

    /**
     * Every Viewer Row of one Video. Walks every cursor page into one list. Use the
     * time of the last read as `$changedSince` (ISO 8601) to fetch rows changed by the
     * nightly count.
     *
     * @return list<ViewerRowData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     * @throws ListPagingException When the list's paging fields would never let the walk finish: an empty or repeated cursor, or a page with no items before the last page.
     */
    public function viewers(string $videoId, ?string $viewerRef = null, ?string $changedSince = null): array
    {
        return $this->sendForAllCursorPages(
            fn (): ListVideoViewersRequest => new ListVideoViewersRequest($videoId, $viewerRef, $changedSince));
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function totals(string $videoId): VideoTotalsData
    {
        return $this->sendFor(new GetVideoTotalsRequest($videoId));
    }
}
