<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Assets;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\AssetData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Data\MultipartValue;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasMultipartBody;

/** @implements ProducesDto<AssetData> */
final class UpdateAssetRequest extends Request implements HasBody, ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasMultipartBody;
    use HydratesData;

    #[Override]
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

    public function createDtoFromResponse(Response $response): AssetData
    {
        return $this->oneFrom($response, AssetData::fromJsonApi(...));
    }

    /** @return array<int, MultipartValue> */
    protected function defaultBody(): array
    {
        return [
            new MultipartValue('file', $this->fileContents, $this->fileName),
        ];
    }
}
