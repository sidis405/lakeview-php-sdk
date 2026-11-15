<?php

declare(strict_types=1);

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\AssetData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Requests\Assets\ListVideoAssetsRequest;
use Lakeview\Sdk\Requests\Operations\GetOperationRequest;
use Saloon\Http\BaseResource;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('fails naming the request when it hydrates a different DTO than asked for', function (): void {
    Saloon::fake([
        MockResponse::make(['data' => ['id' => 'op-1', 'type' => 'operations', 'attributes' => ['status' => 'queued']]], 200),
    ]);

    $resource = new class(fakeConnector()) extends BaseResource
    {
        use SendsTypedRequests;

        public function video(): VideoData
        {
            return $this->sendFor(new GetOperationRequest('op-1'), VideoData::class);
        }
    };

    expect(fn (): VideoData => $resource->video())->toThrow(
        LogicException::class,
        GetOperationRequest::class.' hydrated '.OperationData::class.', expected '.VideoData::class.'.',
    );
});

it('fails naming the request when a list holds a different DTO than asked for', function (): void {
    Saloon::fake([
        MockResponse::make(['data' => [assetResource('ast-1', 'caption', 'en', 0)]], 200),
    ]);

    $resource = new class(fakeConnector()) extends BaseResource
    {
        use SendsTypedRequests;

        /** @return list<VideoData> */
        public function videos(): array
        {
            return $this->sendForList(new ListVideoAssetsRequest('vid-1'), VideoData::class);
        }
    };

    expect(fn (): array => $resource->videos())->toThrow(
        LogicException::class,
        ListVideoAssetsRequest::class.' hydrated a list holding '.AssetData::class.', expected '.VideoData::class.'.',
    );
});
