<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\ApiTokens;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\ApiTokenData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Issue an API token: `POST /api/v1/account/tokens`.
 *
 * Maps to operationId `v1.account.tokens.store`. The JSON body declares a
 * human-readable name plus exactly one of a coarse preset (`read-only`, `full`)
 * or an explicit list of ability strings. The response carries the plaintext
 * token once; it is projected onto {@see ApiTokenData::$plainTextToken} and
 * cannot be read again.
 */
class CreateApiTokenRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array{name: string, preset?: string, abilities?: array<string>}  $payload  The issue body.
     */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/account/tokens';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->payload;
    }

    public function createDtoFromResponse(Response $response): ApiTokenData
    {
        return ApiTokenData::fromJsonApi((array) $response->json('data'));
    }
}
