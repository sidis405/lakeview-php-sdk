<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Exports;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\ExportManifestData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The whole response body is the manifest, with no `data` wrapper around it.
 * The Source (when the Video has one) and any Assets a person uploaded are always in it.
 * `tiers` adds more, e.g. `renditions,assets` also lists the Renditions and generated
 * Assets.
 */
final class ExportVideoRequest extends Request
{
    use EncodesPathParameters;

    #[Override]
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
