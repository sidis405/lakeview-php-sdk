<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\FolderData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * One page of folders, with its parent filter. The caller adds `page` and asks
 * again for each page up to `meta.last_page`.
 *
 * @implements ProducesDto<list<FolderData>>
 */
final class ListFoldersRequest extends Request implements ProducesDto
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    /** `$parentId` false asks for every folder, null for the top-level ones. */
    public function __construct(private readonly int|false|null $parentId = false) {}

    public function resolveEndpoint(): string
    {
        return '/folders';
    }

    /** @return list<FolderData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, FolderData::fromJsonApi(...));
    }

    /**
     * The server reads the string 'null' as "no parent".
     *
     * @return array<string, string>
     */
    #[Override]
    protected function defaultQuery(): array
    {
        if ($this->parentId === false) {
            return [];
        }

        return ['filter[parent_id]' => $this->parentId === null ? 'null' : (string) $this->parentId];
    }
}
