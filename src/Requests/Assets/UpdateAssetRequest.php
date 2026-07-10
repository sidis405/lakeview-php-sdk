<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Assets;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\AssetData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Data\MultipartValue;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasMultipartBody;

/**
 * Correct a caption Asset in place: `PUT /api/v1/assets/{asset}`.
 *
 * Maps to operationId `v1.assets.update`. The body is multipart form data with
 * the corrected caption file.
 */
class UpdateAssetRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasMultipartBody;

    protected Method $method = Method::PUT;

    public function __construct(
        private readonly string $assetId,
        private readonly string $fileContents,
        private readonly string $fileName,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/assets/{$this->encodePathParameter($this->assetId)}";
    }

    /**
     * @return array<int, MultipartValue>
     */
    protected function defaultBody(): array
    {
        return [
            new MultipartValue('file', $this->fileContents, $this->fileName),
        ];
    }

    public function createDtoFromResponse(Response $response): AssetData
    {
        return AssetData::fromJsonApi((array) $response->json('data'));
    }
}
