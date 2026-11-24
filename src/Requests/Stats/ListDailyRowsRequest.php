<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Stats;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\DailyRowData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * One cursor page of Daily Rows. The caller adds the filters and the `cursor`
 * from the page before, and asks again while `meta.next_cursor` is set.
 */
final class ListDailyRowsRequest extends Request
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/stats/daily';
    }

    /** @return list<DailyRowData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, DailyRowData::fromJsonApi(...));
    }
}
