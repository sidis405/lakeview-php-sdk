<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\AssetData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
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
     * Returns every asset in one response; this endpoint has no pages.
     *
     * @return list<AssetData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function forVideo(string $videoId): array
    {
        return $this->sendFor(new ListVideoAssetsRequest($videoId));
    }

    /**
     * `$fileContents` must be a WebVTT or SRT caption file.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function attach(string $videoId, string $language, string $fileContents, string $fileName): AssetData
    {
        return $this->sendFor(new AttachAssetRequest($videoId, $language, $fileContents, $fileName));
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function get(string $assetId): AssetData
    {
        return $this->sendFor(new GetAssetRequest($assetId));
    }

    /**
     * Replaces a caption with a WebVTT or SRT file. The language and track stay
     * those of the existing caption.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function update(string $assetId, string $fileContents, string $fileName): AssetData
    {
        return $this->sendFor(new UpdateAssetRequest($assetId, $fileContents, $fileName));
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $assetId): void
    {
        $this->sendForNoContent(new DeleteAssetRequest($assetId));
    }
}
