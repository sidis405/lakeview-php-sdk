<?php

declare(strict_types=1);

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Operations\GetOperationRequest;
use Saloon\Http\BaseResource;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('fails naming the request when it hydrates a different DTO than asked for', function (): void {
    Saloon::fake([
        MockResponse::make(['data' => ['id' => 'op-1', 'type' => 'operations', 'attributes' => ['status' => 'queued']]], 200),
    ]);

    $resource = new class(new LakeviewConnector('https://example.test/api/v1', 'tok')) extends BaseResource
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
