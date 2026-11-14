<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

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
    /**
     * Always a single complete page: the server does not paginate.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function forVideo(string $videoId): PaginatedCollection
    {
        /** @var PaginatedCollection<AssetData> */
        return $this->connector->send(new ListVideoAssetsRequest($videoId))->throw()->dto();
    }

    /**
     * `$fileContents` must be a WebVTT or SRT caption file.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function attach(string $videoId, string $language, string $fileContents, string $fileName): AssetData
    {
        /** @var AssetData */
        return $this->connector
            ->send(new AttachAssetRequest($videoId, $language, $fileContents, $fileName))
            ->throw()->dto();
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $assetId): AssetData
    {
        /** @var AssetData */
        return $this->connector->send(new GetAssetRequest($assetId))->throw()->dto();
    }

    /**
     * Replaces a caption with a WebVTT or SRT file. The language and track stay
     * those of the existing caption.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function update(string $assetId, string $fileContents, string $fileName): AssetData
    {
        /** @var AssetData */
        return $this->connector
            ->send(new UpdateAssetRequest($assetId, $fileContents, $fileName))
            ->throw()->dto();
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $assetId): void
    {
        $this->connector->send(new DeleteAssetRequest($assetId))->throw();
    }
}
