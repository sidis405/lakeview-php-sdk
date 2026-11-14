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

/**
 * The Assets resource grouping.
 *
 * Reached via `Lakeview::assets()`. Assets are the derived artifacts attached to
 * a Video (caption tracks, thumbnails). The video-scoped list and attach
 * operations live here, alongside the standalone show, update and delete.
 */
class AssetsResource extends BaseResource
{
    /**
     * List the Assets attached to a Video.
     *
     * The endpoint returns the full collection without server-side pagination,
     * so the returned {@see PaginatedCollection} is always a single complete
     * page.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function forVideo(string $videoId): PaginatedCollection
    {
        /** @var PaginatedCollection<AssetData> */
        return $this->connector->send(new ListVideoAssetsRequest($videoId))->throw()->dto();
    }

    /**
     * Attach a caption Asset to a Video by uploading a WebVTT or SRT file.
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
     * Fetch a single Asset by its ID.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $assetId): AssetData
    {
        /** @var AssetData */
        return $this->connector->send(new GetAssetRequest($assetId))->throw()->dto();
    }

    /**
     * Correct a caption Asset in place by uploading a replacement WebVTT or SRT
     * file. The language and track stay those of the existing caption.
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
     * Detach an Asset from its Video. The server replies `204 No Content`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $assetId): void
    {
        $this->connector->send(new DeleteAssetRequest($assetId))->throw();
    }
}
