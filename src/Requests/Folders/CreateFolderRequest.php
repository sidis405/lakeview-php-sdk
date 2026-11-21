<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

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
 * If a folder with this name already exists under the same parent, the server
 * returns that folder (200) instead of making a second one (201).
 */
final class CreateFolderRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{name: string, parent_id?: ?int}  $payload */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/folders';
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
