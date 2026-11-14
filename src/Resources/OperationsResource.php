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
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\Sleeper;
use Saloon\Http\BaseResource;
use Saloon\Http\Connector;

/**
 * The {@see Sleeper} is injectable so tests can assert the honored
 * `poll_after_seconds` sequence without waiting.
 */
class OperationsResource extends BaseResource
{
    use SendsTypedRequests;

    private readonly Sleeper $sleeper;

    public function __construct(Connector $connector, ?Sleeper $sleeper = null)
    {
        parent::__construct($connector);

        $this->sleeper = $sleeper ?? new RealSleeper;
    }

    /**
     * Sends no request. The handle's `refresh()` and `wait()` throw
     * {@see LakeviewRequestException} on a 4xx or 5xx response.
     */
    public function get(string $operationId): Operation
    {
        return new Operation($this->connector, $operationId, $this->sleeper);
    }

    /**
     * @throws OperationFailedException When the Operation ends `failed` or `cancelled`.
     * @throws OperationTimedOutException When it is not terminal within the poll budget.
     * @throws UnexpectedOperationStatusException When a poll reports a status that is neither terminal nor transient.
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function wait(string $operationId): OperationData
    {
        return $this->get($operationId)->wait();
    }

    /**
     * Cancellation is not instant, so the returned status may still be transient.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function cancel(string $operationId): OperationData
    {
        return $this->sendFor(new CancelOperationRequest($operationId), OperationData::class);
    }
}
