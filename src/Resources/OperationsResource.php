<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;
use Lakeview\Sdk\Operations\Operation;
use Lakeview\Sdk\Requests\Operations\CancelOperationRequest;
use Saloon\Http\BaseResource;

class OperationsResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * Builds a handle without sending a request. The handle's `refresh()` and `wait()` throw
     * {@see LakeviewRequestException} on a 4xx or 5xx response.
     */
    public function get(string $operationId): Operation
    {
        return new Operation($this->connector, $operationId);
    }

    /**
     * @throws OperationFailedException When the Operation ends `failed` or `cancelled`.
     * @throws OperationTimedOutException When it is still queued or running after the default number of polls.
     * @throws UnexpectedOperationStatusException When a poll reports a status other than queued, running, succeeded, failed or cancelled.
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function wait(string $operationId): OperationData
    {
        return $this->get($operationId)->wait();
    }

    /**
     * Cancelling takes time, so the returned Operation may still be queued or running.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function cancel(string $operationId): OperationData
    {
        return $this->sendFor(new CancelOperationRequest($operationId), OperationData::class);
    }
}
