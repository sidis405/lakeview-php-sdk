<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Operations;

use InvalidArgumentException;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;
use Lakeview\Sdk\Requests\Operations\GetOperationRequest;
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\Sleeper;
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
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function refresh(): OperationData
    {
        /** @var OperationData $data */
        $data = $this->connector->send(new GetOperationRequest($this->id))->throw()->dto();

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
     * supplies none or a non-positive hint.
     *
     * When the handle was built from an already-terminal snapshot (via
     * {@see self::fromData()}), the terminal outcome is resolved without an
     * opening network poll.
     *
     * @param  int  $maxPolls  Safety bound on the number of polls before giving up on a stuck server.
     *
     * @throws InvalidArgumentException When `$maxPolls` is less than one.
     * @throws OperationFailedException When the Operation reaches a terminal failure.
     * @throws UnexpectedOperationStatusException When a poll reports a status that is neither terminal nor transient.
     * @throws OperationTimedOutException When the Operation does not reach a terminal status within `$maxPolls`.
     * @throws LakeviewRequestException When a poll returns a 4xx or 5xx response.
     */
    public function wait(int $maxPolls = self::DEFAULT_MAX_POLLS): OperationData
    {
        if ($maxPolls < 1) {
            throw new InvalidArgumentException(
                "wait() needs at least one poll; {$maxPolls} given."
            );
        }

        // A handle built from an already-terminal snapshot resolves from that
        // snapshot without an opening network poll.
        if ($this->latest?->isTerminal()) {
            return $this->resolveTerminal($this->latest);
        }

        for ($poll = 0; $poll < $maxPolls; $poll++) {
            $data = $this->refresh();

            if ($data->isTerminal()) {
                return $this->resolveTerminal($data);
            }

            if (! $data->isTransient()) {
                throw UnexpectedOperationStatusException::fromOperation($data);
            }

            // Skip the wait after the final poll: the loop is about to give up,
            // so a trailing sleep buys nothing.
            if ($poll < $maxPolls - 1) {
                $this->sleeper->sleep($this->pollWaitFor($data) * 1000);
            }
        }

        throw new OperationTimedOutException($this->id, $this->latest?->status ?? '', $maxPolls);
    }

    /**
     * Resolve a terminal snapshot: return it on success, raise on failure.
     *
     * @throws OperationFailedException When the terminal status is `failed` or `cancelled`.
     */
    private function resolveTerminal(OperationData $data): OperationData
    {
        if ($data->isSuccessful()) {
            return $data;
        }

        throw OperationFailedException::fromOperation($data);
    }

    /**
     * The number of whole seconds to wait before the next poll. The server's
     * `poll_after_seconds` is honored as the minimum, clamped to
     * {@see self::MAX_POLL_AFTER_SECONDS}. A missing or non-positive hint falls
     * back to {@see self::DEFAULT_POLL_AFTER_SECONDS} so a server cannot drive the
     * handle into back-to-back polling with a zero or negative delay.
     */
    private function pollWaitFor(OperationData $data): int
    {
        $hint = $data->pollAfterSeconds;

        $wait = ($hint !== null && $hint > 0) ? $hint : self::DEFAULT_POLL_AFTER_SECONDS;

        return min($wait, self::MAX_POLL_AFTER_SECONDS);
    }
}
