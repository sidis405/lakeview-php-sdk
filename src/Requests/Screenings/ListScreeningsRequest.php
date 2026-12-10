<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Screenings;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\ScreeningData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * One page of Screenings, newest first. The caller adds `page` and asks again for each
 * page up to `meta.last_page`.
 *
 * @implements ProducesDto<list<ScreeningData>>
 */
final class ListScreeningsRequest extends Request implements ProducesDto
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/screenings';
    }

    /** @return list<ScreeningData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, ScreeningData::fromJsonApi(...));
    }
}
