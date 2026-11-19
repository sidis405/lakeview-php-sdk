<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * The Idempotency-Key makes a retried delete return the first delete's response instead
 * of failing because the folder is already gone.
 */
final class DeleteFolderRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    #[Override]
    protected Method $method = Method::DELETE;

    public function __construct(private readonly string $folderId) {}

    public function resolveEndpoint(): string
    {
        return "/folders/{$this->encodePathParameter($this->folderId)}";
    }
}
