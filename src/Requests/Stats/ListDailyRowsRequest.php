<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Stats;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\DailyRowData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * One cursor page of Daily Rows, with its filters. The caller adds the `cursor`
 * from the page before, and asks again while `meta.next_cursor` is set.
 *
 * @implements ProducesDto<list<DailyRowData>>
 */
final class ListDailyRowsRequest extends Request implements ProducesDto
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(
        private readonly ?string $from = null,
        private readonly ?string $to = null,
        private readonly ?string $changedSince = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/stats/daily';
    }

    /** @return list<DailyRowData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, DailyRowData::fromJsonApi(...));
    }

    /** @return array<string, string> */
    #[Override]
    protected function defaultQuery(): array
    {
        return array_filter([
            'filter[from]' => $this->from,
            'filter[to]' => $this->to,
            'filter[changed_since]' => $this->changedSince,
        ], static fn (?string $value): bool => $value !== null);
    }
}
