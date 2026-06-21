<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Operations\Operation;
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\Sleeper;
use Saloon\Http\BaseResource;
use Saloon\Http\Connector;

/**
 * The Operations resource grouping.
 *
 * Reached via `Lakeview::operations()`. `get()` hands back a typed
 * {@see Operation} handle the caller can `wait()` on; `wait()` is the shortcut
 * that builds the handle and blocks until the Operation is terminal.
 *
 * The poll waits go through an injectable {@see Sleeper}, the same seam the
 * connector uses for retry delays: production sleeps for real, a test substitutes
 * a recorder to assert the honored `poll_after_seconds` sequence without spending
 * wall-clock time.
 */
class OperationsResource extends BaseResource
{
    private readonly Sleeper $sleeper;

    public function __construct(Connector $connector, ?Sleeper $sleeper = null)
    {
        parent::__construct($connector);

        $this->sleeper = $sleeper ?? new RealSleeper;
    }

    /**
     * Get a handle for an Operation by its ID. The handle has not polled yet;
     * call `wait()` to drive it to a terminal status, or `refresh()` for a single
     * snapshot.
     */
    public function get(string $operationId): Operation
    {
        return new Operation($this->connector, $operationId, $this->sleeper);
    }

    /**
     * Poll an Operation until it reaches a terminal status.
     *
     * Returns the terminal {@see OperationData} on success. Raises
     * {@see OperationFailedException} when the Operation
     * ends `failed` or `cancelled`.
     */
    public function wait(string $operationId): OperationData
    {
        return $this->get($operationId)->wait();
    }
}
