<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\FolderData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The server omits `subfolders` and `videos` unless `?include=` asks for them.
 * Pass `$include` to FoldersResource::get().
 */
final class GetFolderRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $folderId) {}

    public function resolveEndpoint(): string
    {
        return "/folders/{$this->encodePathParameter($this->folderId)}";
    }

    public function createDtoFromResponse(Response $response): FolderData
    {
        return FolderData::fromJsonApi(
            data: (array) $response->json('data'),
            included: (array) $response->json('included', []),
        );
    }
}
