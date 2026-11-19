<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\RenditionData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The server does not paginate this list, so it comes back whole.
 */
final class ListVideoRenditionsRequest extends Request
{
    use EncodesPathParameters;
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/renditions";
    }

    /** @return list<RenditionData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, RenditionData::fromJsonApi(...));
    }
}
