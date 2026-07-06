<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\VideoData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Archive a Video: `POST /api/v1/videos/{video}/archive`.
 *
 * Maps to operationId `v1.videos.archive`. Archiving is synchronous: the server
 * returns the updated 200 `VideoResource` directly (not an Operation handle),
 * projected into a flat {@see VideoData} where `archivedAt` and `archivedReason`
 * are now populated.
 *
 * This is a bodyless mutating request and carries an auto-generated
 * Idempotency-Key.
 */
class ArchiveVideoRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/archive";
    }

    public function createDtoFromResponse(Response $response): VideoData
    {
        return VideoData::fromJsonApi(
            data: (array) $response->json('data'),
            included: (array) $response->json('included', []),
        );
    }
}
