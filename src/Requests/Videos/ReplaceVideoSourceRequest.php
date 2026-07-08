<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\OperationData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Replace a Video's Source and reprocess it:
 * `POST /api/v1/videos/{video}/replace-source`.
 *
 * Maps to operationId `v1.videos.replaceSource`. Swapping the Source is async:
 * the server returns a 202 with an Operation handle, projected into the initial
 * {@see OperationData} snapshot. Poll the Operation until it reaches a terminal
 * status. The document `meta.poll_after_seconds` is passed through for the poll
 * loop.
 *
 * This is a bodyless mutating request and carries an auto-generated
 * Idempotency-Key.
 */
class ReplaceVideoSourceRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/replace-source";
    }

    public function createDtoFromResponse(Response $response): OperationData
    {
        return OperationData::fromJsonApi(
            data: (array) $response->json('data'),
            documentMeta: (array) $response->json('meta', []),
        );
    }
}
