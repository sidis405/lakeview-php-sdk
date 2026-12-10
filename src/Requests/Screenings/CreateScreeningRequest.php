<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Screenings;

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
 * A premiere sends one `video_id`; a channel sends `items` and `loops`. A null or absent
 * `starts_at` starts the Screening now. The Idempotency-Key stops a retried create from
 * booking a second Screening.
 *
 * @implements ProducesDto<ScreeningData>
 */
final class CreateScreeningRequest extends Request implements HasBody, ProducesDto
{
    use HasIdempotencyKey;
    use HydratesData;
    use SendsPayload;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{title: string, label?: string|null, starts_at?: string|null, loops?: bool, video_id?: string, items?: list<array{video_id: string}>}  $payload */
    public function __construct(private readonly array $payload, ?string $idempotencyKey = null)
    {
        $this->idempotencyKey = $idempotencyKey;
    }

    public function resolveEndpoint(): string
    {
        return '/screenings';
    }

    public function createDtoFromResponse(Response $response): ScreeningData
    {
        return $this->oneFrom($response, ScreeningData::fromJsonApi(...));
    }
}
