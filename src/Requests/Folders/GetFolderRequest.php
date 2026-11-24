<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\FolderData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The server omits `subfolders` and `videos` unless the `include` query
 * parameter asks for them.
 *
 * @implements ProducesDto<FolderData>
 */
final class GetFolderRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HydratesData;

    #[Override]
    protected Method $method = Method::GET;

    /** @param  array<string>  $include */
    public function __construct(
        private readonly string $folderId,
        private readonly array $include = [],
    ) {}

    public function resolveEndpoint(): string
    {
        return "/folders/{$this->encodePathParameter($this->folderId)}";
    }

    public function createDtoFromResponse(Response $response): FolderData
    {
        return $this->oneFrom($response, FolderData::fromJsonApi(...));
    }

    /** @return array<string, string> */
    protected function defaultQuery(): array
    {
        return $this->include === [] ? [] : ['include' => implode(',', $this->include)];
    }
}
