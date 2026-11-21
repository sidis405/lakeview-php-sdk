<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\ApiTokens;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\ApiTokenData;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Send exactly one of `preset` or `abilities`. The token itself is in this response
 * only and can't be read again.
 */
final class CreateApiTokenRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{name: string, preset?: string, abilities?: array<string>}  $payload */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/account/tokens';
    }

    public function createDtoFromResponse(Response $response): ApiTokenData
    {
        return $this->oneFrom($response, ApiTokenData::fromJsonApi(...));
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return $this->payload;
    }
}
