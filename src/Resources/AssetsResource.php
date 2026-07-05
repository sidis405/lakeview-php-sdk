<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\AssetData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Requests\Assets\AttachAssetRequest;
use Lakeview\Sdk\Requests\Assets\DeleteAssetRequest;
use Lakeview\Sdk\Requests\Assets\GetAssetRequest;
use Lakeview\Sdk\Requests\Assets\ListVideoAssetsRequest;
use Saloon\Http\BaseResource;

/**
 * The Assets resource grouping.
 *
 * Reached via `Lakeview::assets()`. Assets are the derived artifacts attached to
 * a Video (caption tracks, thumbnails). The video-scoped list and attach
 * operations live here, alongside the standalone show and delete.
 */
class AssetsResource extends BaseResource
{
    /**
     * List the Assets attached to a Video.
     *
     * The endpoint returns the full collection without server-side pagination,
     * so the returned {@see PaginatedCollection} is always a single complete
     * page (nextUrl/prevUrl will be null).
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function forVideo(string $videoId): PaginatedCollection
    {
        /** @var PaginatedCollection<AssetData> */
        return $this->connector->send(new ListVideoAssetsRequest($videoId))->dtoOrFail();
    }

    /**
     * Attach a caption Asset to a Video by uploading a WebVTT or SRT file.
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function attach(string $videoId, string $language, string $fileContents, string $fileName): AssetData
    {
        /** @var AssetData */
        return $this->connector
            ->send(new AttachAssetRequest($videoId, $language, $fileContents, $fileName))
            ->dtoOrFail();
    }

    /**
     * Fetch a single Asset by its ID.
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function get(string $assetId): AssetData
    {
        /** @var AssetData */
        return $this->connector->send(new GetAssetRequest($assetId))->dtoOrFail();
    }

    /**
     * Detach an Asset from its Video. The server replies `204 No Content`.
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $assetId): void
    {
        $this->connector->send(new DeleteAssetRequest($assetId))->dtoOrFail();
    }
}
