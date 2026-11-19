<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Revoking twice is harmless. A folder share link id gets a 403.
 */
final class DeleteWatchLinkRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    #[Override]
    protected Method $method = Method::DELETE;

    public function __construct(private readonly string $watchLinkId) {}

    public function resolveEndpoint(): string
    {
        return "/watch-links/{$this->encodePathParameter($this->watchLinkId)}";
    }
}
