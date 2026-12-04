<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\PublicLinkData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Turning it on again returns the same link.
 *
 * @implements ProducesDto<PublicLinkData>
 */
final class TurnOnPublicLinkRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HydratesData;

    #[Override]
    protected Method $method = Method::PUT;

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
