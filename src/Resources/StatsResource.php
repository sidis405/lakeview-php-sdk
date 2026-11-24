<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\DailyRowData;
use Lakeview\Sdk\Data\LiveRowData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Stats\ListDailyRowsRequest;
use Lakeview\Sdk\Requests\Stats\ListLiveRowsRequest;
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
     */
    public function daily(?string $from = null, ?string $to = null, ?string $changedSince = null): array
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
     */
    public function liveDaily(?string $from = null, ?string $to = null, ?string $changedSince = null, ?string $liveStreamId = null): array
    {
        return $this->sendForAllCursorPages(
            fn (): ListLiveRowsRequest => new ListLiveRowsRequest($from, $to, $changedSince, $liveStreamId));
    }
}
