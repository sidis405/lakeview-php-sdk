<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Assets;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Detach an Asset from its Video: `DELETE /api/v1/assets/{asset}`.
 *
 * Maps to operationId `v1.assets.destroy`. The server replies `204 No Content`,
 * so there is no DTO to project; the resource method returns void after the
 * connector confirms a success status.
 */
class DeleteAssetRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::DELETE;

    public function __construct(private readonly string $assetId) {}

    public function resolveEndpoint(): string
    {
        return "/assets/{$this->encodePathParameter($this->assetId)}";
    }
}
