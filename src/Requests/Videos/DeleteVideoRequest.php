<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * The Idempotency-Key makes a retried delete return the first delete's response instead
 * of failing because the Video is already gone.
 */
final class DeleteVideoRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    #[Override]
    protected Method $method = Method::DELETE;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}";
    }
}
