<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\ApiTokens;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Revoke an API token: `DELETE /api/v1/account/tokens/{tokenId}`.
 *
 * Maps to operationId `v1.account.tokens.destroy`. Deletes one of the caller's
 * own tokens and returns no content. A token id that belongs to another user or
 * never existed is a not-found.
 */
class DeleteApiTokenRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::DELETE;

    public function __construct(private readonly string $tokenId) {}

    public function resolveEndpoint(): string
    {
        return "/account/tokens/{$this->encodePathParameter($this->tokenId)}";
    }
}
