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
 * Attach a caption Asset to a Video: `POST /api/v1/videos/{video}/assets`.
 *
 * Maps to operationId `v1.videos.assets.store`. The body is multipart form data:
 * a BCP-47 `language` tag and the uploaded WebVTT or SRT `file`. The created
 * asset is projected into a flat {@see AssetData}.
 */
class AttachAssetRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasMultipartBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $videoId,
        private readonly string $language,
        private readonly string $fileContents,
        private readonly string $fileName,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/assets";
    }

    /**
     * @return array<int, MultipartValue>
     */
    protected function defaultBody(): array
    {
        return [
            new MultipartValue('language', $this->language),
            new MultipartValue('file', $this->fileContents, $this->fileName),
        ];
    }

    public function createDtoFromResponse(Response $response): AssetData
    {
        return AssetData::fromJsonApi((array) $response->json('data'));
    }
}
