<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Account;

use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\StorageStatsData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<StorageStatsData> */
final class GetAccountStorageRequest extends Request implements ProducesDto
{
    use HydratesData;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/storage';
    }

    public function createDtoFromResponse(Response $response): StorageStatsData
    {
        return $this->oneFrom($response, StorageStatsData::fromJsonApi(...));
    }
}
