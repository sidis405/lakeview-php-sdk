<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\ApiTokens;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\ApiTokenData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The server does not paginate this list, so it comes back whole.
 * Listed tokens never include the token value, plain or hashed.
 *
 * @implements ProducesDto<list<ApiTokenData>>
 */
final class ListApiTokensRequest extends Request implements ProducesDto
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/tokens';
    }

    /** @return list<ApiTokenData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, ApiTokenData::fromJsonApi(...));
    }
}
