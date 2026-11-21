<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\FolderData;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Gives a folder a new parent. The body always carries `parent_id`: null moves
 * the folder to the top level.
 */
final class MoveFolderRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::PATCH;

    /** @param  array{parent_id: ?int}  $payload */
    public function __construct(
        private readonly string $folderId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/folders/{$this->encodePathParameter($this->folderId)}/parent";
    }

    public function createDtoFromResponse(Response $response): FolderData
    {
        return $this->oneFrom($response, fn (array $data): FolderData => FolderData::fromJsonApi($data));
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return $this->payload;
    }
}
