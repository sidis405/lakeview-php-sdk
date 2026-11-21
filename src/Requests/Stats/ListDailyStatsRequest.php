<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Stats;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\DailyStatData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * One cursor page of daily stats. The caller adds the filters and the `cursor`
 * from the page before, and asks again while `meta.next_cursor` is set.
 */
final class ListDailyStatsRequest extends Request
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/stats/daily';
    }

    /** @return list<DailyStatData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, DailyStatData::fromJsonApi(...));
    }
}
