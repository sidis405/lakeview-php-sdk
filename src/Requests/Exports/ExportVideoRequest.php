<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Exports;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\ExportManifestData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch the export manifest for a single video: `GET /api/v1/videos/{video}/export`.
 *
 * Maps to operationId `v1.videos.export`. The response is a plain
 * `application/json` object (not a JSON:API envelope) — the whole body IS the
 * manifest, projected into an {@see ExportManifestData}.
 *
 * The optional `tiers` query parameter filters the objects returned: for example
 * `?tiers=renditions,assets` omits the source file. When empty, all tiers are
 * returned and the query parameter is omitted.
 */
class ExportVideoRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    /**
     * @param  list<string>  $tiers  Tier filters to apply (omit for all tiers).
     */
    public function __construct(
        private readonly string $videoId,
        private readonly array $tiers = [],
    ) {
        if ($this->tiers !== []) {
            $this->query()->add('tiers', implode(',', $this->tiers));
        }
    }

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/export";
    }

    public function createDtoFromResponse(Response $response): ExportManifestData
    {
        return ExportManifestData::fromArray((array) $response->json());
    }
}
