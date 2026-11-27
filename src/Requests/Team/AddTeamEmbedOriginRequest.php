<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Team;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Concerns\SendsPayload;
use Lakeview\Sdk\Data\TeamEmbedOriginsData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<TeamEmbedOriginsData> */
final class AddTeamEmbedOriginRequest extends Request implements HasBody, ProducesDto
{
    use HasIdempotencyKey;
    use HydratesData;
    use SendsPayload;

    #[Override]
    protected Method $method = Method::POST;

    public function __construct(string $origin)
    {
        $this->payload = ['origin' => $origin];
    }

    public function resolveEndpoint(): string
    {
        return '/team/embed-origins';
    }

    public function createDtoFromResponse(Response $response): TeamEmbedOriginsData
    {
        return $this->oneFrom($response, TeamEmbedOriginsData::fromJsonApi(...));
    }
}
