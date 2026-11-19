<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Folders;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Revoking twice is harmless. A watch link id gets a 403.
 */
final class DeleteFolderShareLinkRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    #[Override]
    protected Method $method = Method::DELETE;

    public function __construct(private readonly string $shareLinkId) {}

    public function resolveEndpoint(): string
    {
        return "/folder-share-links/{$this->encodePathParameter($this->shareLinkId)}";
    }
}
