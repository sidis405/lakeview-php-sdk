<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\PublicLinkData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * A 404 while the Video's Public Link is off.
 *
 * @implements ProducesDto<PublicLinkData>
 */
final class GetPublicLinkRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HydratesData;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/public-link";
    }

    public function createDtoFromResponse(Response $response): PublicLinkData
    {
        return $this->oneFrom($response, PublicLinkData::fromJsonApi(...));
    }
}
