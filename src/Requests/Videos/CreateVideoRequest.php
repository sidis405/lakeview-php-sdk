<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\VideoData;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * The created Video has no Source attached. The Idempotency-Key stops a retried
 * POST from creating a second Video.
 */
final class CreateVideoRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{title: string, description?: ?string, tags?: list<string>, orientation?: ?string}  $payload */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/videos';
    }

    public function createDtoFromResponse(Response $response): VideoData
    {
        return VideoData::fromJsonApi(
            data: (array) $response->json('data'),
            included: (array) $response->json('included', []),
        );
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return $this->payload;
    }
}
