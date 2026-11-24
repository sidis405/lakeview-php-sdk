<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\ApiTokens;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * A token id that belongs to another Team gets the same 404 as one that never existed.
 */
final class DeleteApiTokenRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    #[Override]
    protected Method $method = Method::DELETE;

    public function __construct(private readonly string $tokenId) {}

    public function resolveEndpoint(): string
    {
        return "/account/tokens/{$this->encodePathParameter($this->tokenId)}";
    }
}
