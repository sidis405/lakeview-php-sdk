<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\DailyStatData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Stats\ListDailyStatsRequest;
use Saloon\Http\BaseResource;

class StatsResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * Every daily stat for a range of finished UTC days (`$from` and `$to` as
     * `YYYY-MM-DD`), or every one that changed after `$changedSince` (ISO 8601).
     * Today's row never comes back, and a late watch can change a row up to 2 days
     * after its day, so a nightly job passes the time of its last read. Walks every
     * cursor page into one list.
     *
     * @return list<DailyStatData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function daily(?string $from = null, ?string $to = null, ?string $changedSince = null): array
    {
        $filters = array_filter(
            ['filter[from]' => $from, 'filter[to]' => $to, 'filter[changed_since]' => $changedSince],
            static fn (?string $value): bool => $value !== null,
        );
        $rows = [];
        $cursor = null;

        do {
            $request = new ListDailyStatsRequest;
            $request->query()->merge($cursor === null ? $filters : [...$filters, 'cursor' => $cursor]);

            $response = $this->connector->send($request)->throw();
            $rows = [...$rows, ...$this->dtoListFrom($response, DailyStatData::class)];
            $cursor = $response->json('meta.next_cursor');
        } while ($cursor !== null);

        return $rows;
    }
}
