<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Tags;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\TagData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The server does not paginate this list.
 *
 * @implements ProducesDto<list<TagData>>
 */
final class ListTagsRequest extends Request implements ProducesDto
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/tags';
    }

    /** @return list<TagData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, TagData::fromJsonApi(...));
    }
}
