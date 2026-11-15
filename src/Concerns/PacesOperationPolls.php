<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use InvalidArgumentException;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;

/**
 * The one poll loop behind every blocking wait, so the guard, pacing and
 * timeout cannot drift between the Operation handle and the export wait.
 */
trait PacesOperationPolls
{
    /** Clamps the server's poll_after_seconds so a hostile server cannot force an unbounded sleep. */
    private const int MAX_POLL_AFTER_SECONDS = 300;

    /** Used when the hint is missing or non-positive, so polling is never back-to-back. */
    private const int DEFAULT_POLL_AFTER_SECONDS = 2;

    /** Bounds a wait so a stuck server cannot loop it forever. Callers can raise it per call. */
    private const int DEFAULT_MAX_POLLS = 600;

    abstract private function pause(int $milliseconds): void;

    /**
     * Callers check before any request, so a bad budget never creates work it cannot wait for.
     *
     * @throws InvalidArgumentException When `$maxPolls` is less than one.
     */
    private function assertCanPoll(string $method, int $maxPolls): void
    {
        if ($maxPolls < 1) {
            throw new InvalidArgumentException(
                "{$method}() needs at least one poll; {$maxPolls} given."
            );
        }
    }

    /**
     * @param  Closure(): OperationData  $poll  Sends one poll.
     *
     * @throws OperationFailedException When the Operation ends `failed` or `cancelled`.
     * @throws UnexpectedOperationStatusException When a poll reports a status that is neither terminal nor transient.
     * @throws OperationTimedOutException When no terminal status arrives within `$maxPolls`.
     */
    private function pollUntilSucceeded(string $operationId, int $maxPolls, Closure $poll): OperationData
    {
        $latest = null;

        for ($attempt = 0; $attempt < $maxPolls; $attempt++) {
            $latest = $poll();

            if ($latest->isTerminal()) {
                return $this->succeededOrThrow($latest);
            }

            if (! $latest->isTransient()) {
                throw UnexpectedOperationStatusException::fromOperation($latest);
            }

            // A sleep after the final poll would only delay the timeout.
            if ($attempt < $maxPolls - 1) {
                $this->pause($this->pollWaitFor($latest) * 1000);
            }
        }

        throw new OperationTimedOutException($operationId, $latest->status ?? '', $maxPolls);
    }

    /** @throws OperationFailedException */
    private function succeededOrThrow(OperationData $operation): OperationData
    {
        if ($operation->isSuccessful()) {
            return $operation;
        }

        throw OperationFailedException::fromOperation($operation);
    }

    private function pollWaitFor(OperationData $operation): int
    {
        $hint = $operation->pollAfterSeconds;

        $wait = ($hint !== null && $hint > 0) ? $hint : self::DEFAULT_POLL_AFTER_SECONDS;

        return min($wait, self::MAX_POLL_AFTER_SECONDS);
    }
}
