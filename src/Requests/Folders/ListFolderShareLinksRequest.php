<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\FolderShareLinkData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Only the active links, newest first, and none of them carries its url.
 * The server does not paginate this list.
 *
 * @implements ProducesDto<list<FolderShareLinkData>>
 */
final class ListFolderShareLinksRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $folderId) {}

    public function resolveEndpoint(): string
    {
        return "/folders/{$this->encodePathParameter($this->folderId)}/share-links";
    }

    /** @return list<FolderShareLinkData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, FolderShareLinkData::fromJsonApi(...));
    }
}
