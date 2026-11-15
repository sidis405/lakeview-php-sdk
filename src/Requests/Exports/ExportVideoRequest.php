<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Exports;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\ExportManifestData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The response is plain JSON, not a JSON:API envelope: the whole body is the
 * manifest. `tiers` filters the objects, e.g. `renditions,assets` leaves out the
 * source file.
 */
final class ExportVideoRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    /** @param  list<string>  $tiers */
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
