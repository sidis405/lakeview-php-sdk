<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Concerns\SendsPayload;
use Lakeview\Sdk\Data\FolderData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Renames a folder. This endpoint cannot change the folder's parent.
 *
 * @implements ProducesDto<FolderData>
 */
final class UpdateFolderRequest extends Request implements HasBody, ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HydratesData;
    use SendsPayload;

    #[Override]
    protected Method $method = Method::PATCH;

    /** @param  array{name: string}  $payload */
    public function __construct(
        private readonly string $folderId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/folders/{$this->encodePathParameter($this->folderId)}";
    }

    public function createDtoFromResponse(Response $response): FolderData
    {
        return $this->oneFrom($response, fn (array $data): FolderData => FolderData::fromJsonApi($data));
    }
}
