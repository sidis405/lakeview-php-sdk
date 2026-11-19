<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\WatchLinkData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Only the active links, newest first, and none of them carries its url.
 * The server does not paginate this list.
 */
final class ListWatchLinksRequest extends Request
{
    use EncodesPathParameters;
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/watch-links";
    }

    /** @return list<WatchLinkData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, WatchLinkData::fromJsonApi(...));
    }
}
