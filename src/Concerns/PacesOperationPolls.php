<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use InvalidArgumentException;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;

/**
 * Every blocking wait polls through this loop: the Operation handle and the
 * library export both use it. One loop keeps their input check, the sleep
 * between polls and the timeout the same.
 */
trait PacesOperationPolls
{
    /** Used when `poll_after_seconds` is missing, so we never poll without a pause. */
    private const int DEFAULT_POLL_AFTER_SECONDS = 2;

    /**
     * How many polls a wait makes before it gives up, so a server that never finishes
     * can't hold the caller forever. Callers can raise it per call.
     */
    private const int DEFAULT_MAX_POLLS = 600;

    abstract private function pause(int $milliseconds): void;

    /**
     * Callers run this before sending any request, so a `$maxPolls` below one fails
     * before it starts server work that nobody would wait for.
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
     * @throws OperationTimedOutException When the Operation is still queued or running after `$maxPolls` polls.
     */
    private function pollUntilSucceeded(string $operationId, int $maxPolls, Closure $poll): OperationData
    {
        $latest = null;

        for ($attempt = 0; $attempt < $maxPolls; $attempt++) {
            $latest = $poll();

            if ($latest->isTerminal()) {
                return $this->succeededOrThrow($latest);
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
        return $operation->pollAfterSeconds ?? self::DEFAULT_POLL_AFTER_SECONDS;
    }
}
