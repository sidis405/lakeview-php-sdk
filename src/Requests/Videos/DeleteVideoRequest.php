<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Delete a Video: `DELETE /api/v1/videos/{video}`.
 *
 * Maps to operationId `v1.videos.destroy`. The server returns a 204 with no
 * body, so there is no DTO to project; the resource method returns void and a
 * failure surfaces as a typed exception.
 *
 * This is a mutating request and carries an auto-generated Idempotency-Key so a
 * retried delete replays the original outcome rather than erroring on an
 * already-deleted Video.
 */
class DeleteVideoRequest extends Request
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
