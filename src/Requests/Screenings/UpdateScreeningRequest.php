<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Screenings;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Concerns\SendsPayload;
use Lakeview\Sdk\Data\ScreeningData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The start time changes only before the Screening starts. While it plays, only a channel
 * takes a new list: the Video playing now plays to its end, then the new list starts.
 *
 * @implements ProducesDto<ScreeningData>
 */
final class UpdateScreeningRequest extends Request implements HasBody, ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HydratesData;
    use SendsPayload;

    #[Override]
    protected Method $method = Method::PATCH;

    /** @param  array{starts_at?: string, items?: list<array{video_id: string}>}  $payload */
    public function __construct(
        private readonly string $screeningId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/screenings/{$this->encodePathParameter($this->screeningId)}";
    }

    public function createDtoFromResponse(Response $response): ScreeningData
    {
        return $this->oneFrom($response, ScreeningData::fromJsonApi(...));
    }
}
