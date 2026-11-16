<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\FolderData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * One page of folders (the server sends 25 a page). FoldersResource::list() adds
 * the `page` and `filter[parent_id]` query parameters and walks every page.
 */
final class ListFoldersRequest extends Request
{
    use HydratesDataList;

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
