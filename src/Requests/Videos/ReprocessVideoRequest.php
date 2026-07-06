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
 * Reprocess a Video's Source from scratch: `POST /api/v1/videos/{video}/reprocess`.
 *
 * Maps to operationId `v1.videos.reprocess`. Reprocessing is async: the server
 * queues the work and returns a 202 with an Operation handle, projected into the
 * initial {@see OperationData} snapshot. Poll the Operation until it reaches a
 * terminal status. The document `meta.poll_after_seconds` is passed through so
 * the poll loop can honor the server's recommended first-poll delay.
 *
 * This is a bodyless mutating request and carries an auto-generated
 * Idempotency-Key.
 */
class ReprocessVideoRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/reprocess";
    }

    public function createDtoFromResponse(Response $response): OperationData
    {
        return OperationData::fromJsonApi(
            data: (array) $response->json('data'),
            documentMeta: (array) $response->json('meta', []),
        );
    }
}
