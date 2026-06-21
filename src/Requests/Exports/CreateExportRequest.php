<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Exports;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\OperationData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Kick off a whole-library export: `POST /api/v1/exports`.
 *
 * Maps to operationId `v1.exports.store`. The export is async — the server
 * queues the work and returns a 202 with an Operation resource. Poll
 * `GET /exports/{id}` via {@see GetExportRequest} until the Operation reaches
 * a terminal status and `meta.manifest` is populated.
 *
 * This is a mutating request and therefore carries an auto-generated
 * Idempotency-Key so a retried POST deduplicates against the original within
 * the server's 24h replay window instead of creating a duplicate export.
 *
 * `tiers` is optional. When empty, the key is omitted from the body entirely
 * so the server's default (all tiers) path is exercised. When non-empty, the
 * tiers array is sent as-is (e.g. `["renditions"]`).
 */
class CreateExportRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  list<string>  $tiers  Tier filters (omit for all tiers).
     */
    public function __construct(private readonly array $tiers = []) {}

    public function resolveEndpoint(): string
    {
        return '/exports';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        if ($this->tiers === []) {
            return [];
        }

        return ['tiers' => $this->tiers];
    }

    /**
     * Project the 202 response into the initial {@see OperationData} snapshot.
     * The document `meta.poll_after_seconds` is passed through so the resource's
     * poll loop can honor the server's recommended first-poll delay.
     */
    public function createDtoFromResponse(Response $response): OperationData
    {
        return OperationData::fromJsonApi(
            data: (array) $response->json('data'),
            documentMeta: (array) $response->json('meta', []),
        );
    }
}
