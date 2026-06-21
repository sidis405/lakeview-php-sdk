<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Operations;

use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Requests\Operations\GetOperationRequest;
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\Sleeper;
use RuntimeException;
use Saloon\Http\Connector;

/**
 * A typed handle over a long-running Operation.
 *
 * An async mutation returns one of these instead of blocking. The caller drives
 * it with `wait()`, which polls `GET /operations/{id}` until the Operation
 * reaches a terminal status, then returns the terminal snapshot on success or
 * raises {@see OperationFailedException} on a `failed`/`cancelled` outcome.
 *
 * Polling honors the server's own pacing: each wait between polls is at least the
 * Operation's `poll_after_seconds`, not a fixed interval. The honored delay is
 * clamped to {@see self::MAX_POLL_AFTER_SECONDS} so a misbehaving server cannot
 * force an unbounded blocking sleep, mirroring the connector's retry clamp.
 */
class Operation
{
    /**
     * The longest server-requested poll delay the handle will actually sleep
     * before the next poll. Mirrors the connector's retry clamp so a hostile
     * server cannot force an unbounded blocking sleep.
     */
    private const MAX_POLL_AFTER_SECONDS = 300;

    /**
     * The wait used between polls when the server supplies no `poll_after_seconds`
     * (neither on the attribute nor in the document meta). A small constant so a
     * server that omits the hint still gets gently spaced polling.
     */
    private const DEFAULT_POLL_AFTER_SECONDS = 2;

    /**
     * The maximum number of polls `wait()` performs before giving up on a stuck
     * server. A safety bound so the loop cannot run forever; callers that expect a
     * very long Operation can raise it.
     */
    private const DEFAULT_MAX_POLLS = 600;

    private readonly Sleeper $sleeper;

    public function __construct(
        private readonly Connector $connector,
        public readonly string $id,
        ?Sleeper $sleeper = null,
        private ?OperationData $latest = null,
    ) {
        $this->sleeper = $sleeper ?? new RealSleeper;
    }

    /**
     * Build a handle from an Operation snapshot, e.g. the one an async mutation
     * returned, so the caller can `wait()` on it directly.
     */
    public static function fromData(Connector $connector, OperationData $operation, ?Sleeper $sleeper = null): self
    {
        return new self($connector, $operation->id, $sleeper, $operation);
    }

    /**
     * The last snapshot this handle observed, or null if it has not polled yet.
     */
    public function latest(): ?OperationData
    {
        return $this->latest;
    }

    /**
     * Poll the Operation once, store the snapshot, and return it.
     */
    public function refresh(): OperationData
    {
        /** @var OperationData $data */
        $data = $this->connector->send(new GetOperationRequest($this->id))->dtoOrFail();

        return $this->latest = $data;
    }

    /**
     * Poll until the Operation reaches a terminal status.
     *
     * Returns the terminal {@see OperationData} on success. Raises
     * {@see OperationFailedException} when the Operation ends `failed` or
     * `cancelled`. Between polls it sleeps at least the server's
     * `poll_after_seconds` (clamped to {@see self::MAX_POLL_AFTER_SECONDS}),
     * falling back to {@see self::DEFAULT_POLL_AFTER_SECONDS} when the server
     * supplied none.
     *
     * @param  int  $maxPolls  Safety bound on the number of polls before giving up on a stuck server.
     *
     * @throws OperationFailedException When the Operation reaches a terminal failure.
     * @throws RuntimeException When the Operation does not reach a terminal status within `$maxPolls`.
     */
    public function wait(int $maxPolls = self::DEFAULT_MAX_POLLS): OperationData
    {
        for ($poll = 0; $poll < $maxPolls; $poll++) {
            $data = $this->refresh();

            if ($data->isTerminal()) {
                if ($data->isSuccessful()) {
                    return $data;
                }

                throw OperationFailedException::fromOperation($data);
            }

            $wait = min(
                $data->pollAfterSeconds ?? self::DEFAULT_POLL_AFTER_SECONDS,
                self::MAX_POLL_AFTER_SECONDS,
            );

            $this->sleeper->sleep($wait);
        }

        throw new RuntimeException(
            "Operation {$this->id} did not reach a terminal status within {$maxPolls} polls."
        );
    }
}
