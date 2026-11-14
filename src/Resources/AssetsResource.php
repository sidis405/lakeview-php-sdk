<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\AssetData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Assets\AttachAssetRequest;
use Lakeview\Sdk\Requests\Assets\DeleteAssetRequest;
use Lakeview\Sdk\Requests\Assets\GetAssetRequest;
use Lakeview\Sdk\Requests\Assets\ListVideoAssetsRequest;
use Lakeview\Sdk\Requests\Assets\UpdateAssetRequest;
use Saloon\Http\BaseResource;

class AssetsResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * Always a single complete page: the server does not paginate.
     *
     * @return PaginatedCollection<AssetData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function forVideo(string $videoId): PaginatedCollection
    {
        return $this->sendForCollection(new ListVideoAssetsRequest($videoId), AssetData::class);
    }

    /**
     * `$fileContents` must be a WebVTT or SRT caption file.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function attach(string $videoId, string $language, string $fileContents, string $fileName): AssetData
    {
        return $this->sendFor(new AttachAssetRequest($videoId, $language, $fileContents, $fileName), AssetData::class);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $assetId): AssetData
    {
        return $this->sendFor(new GetAssetRequest($assetId), AssetData::class);
    }

    /**
     * Replaces a caption with a WebVTT or SRT file. The language and track stay
     * those of the existing caption.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function update(string $assetId, string $fileContents, string $fileName): AssetData
    {
        return $this->sendFor(new UpdateAssetRequest($assetId, $fileContents, $fileName), AssetData::class);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $assetId): void
    {
        $this->connector->send(new DeleteAssetRequest($assetId))->throw();
    }
}
