<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\FolderData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * One page of folders. The caller adds the `page` and `filter[parent_id]` query
 * parameters, and asks again for each page up to `meta.last_page`.
 */
final class ListFoldersRequest extends Request
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/folders';
    }

    /** @return list<FolderData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, FolderData::fromJsonApi(...));
    }
}
