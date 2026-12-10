<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Screenings;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\HlsLinkData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Only the active links, newest first, each with its url.
 * The server does not paginate this list.
 *
 * @implements ProducesDto<list<HlsLinkData>>
 */
final class ListHlsLinksRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $screeningId) {}

    public function resolveEndpoint(): string
    {
        return "/screenings/{$this->encodePathParameter($this->screeningId)}/hls-links";
    }

    /** @return list<HlsLinkData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, HlsLinkData::fromJsonApi(...));
    }
}
