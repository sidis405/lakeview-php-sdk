<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * The Idempotency-Key makes a retried delete replay the original outcome instead
 * of failing on an already-deleted Video.
 */
final class DeleteVideoRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::DELETE;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}";
    }
}
