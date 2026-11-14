<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Operations;

use InvalidArgumentException;
use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;
use Lakeview\Sdk\Requests\Operations\GetOperationRequest;
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\Sleeper;
use Saloon\Http\Connector;

class Operation
{
    use SendsTypedRequests;

    /** Clamps the server's poll_after_seconds so a hostile server cannot force an unbounded sleep. */
    private const int MAX_POLL_AFTER_SECONDS = 300;

    /** Used when the hint is missing or non-positive, so polling is never back-to-back. */
    private const int DEFAULT_POLL_AFTER_SECONDS = 2;

    /** Bounds wait() so a stuck server cannot loop it forever. Callers can raise it per call. */
    private const int DEFAULT_MAX_POLLS = 600;

    private readonly Sleeper $sleeper;

    public function __construct(
        private readonly Connector $connector,
        public readonly string $id,
        ?Sleeper $sleeper = null,
        private ?OperationData $latest = null,
    ) {
        $this->sleeper = $sleeper ?? new RealSleeper;
    }

    public static function fromData(Connector $connector, OperationData $operation, ?Sleeper $sleeper = null): self
    {
        return new self($connector, $operation->id, $sleeper, $operation);
    }

    public function latest(): ?OperationData
    {
        return $this->latest;
    }

    /** @throws LakeviewRequestException */
    public function refresh(): OperationData
    {
        return $this->latest = $this->sendFor(new GetOperationRequest($this->id), OperationData::class);
    }

    /**
     * @throws InvalidArgumentException When `$maxPolls` is less than one.
     * @throws OperationFailedException When the Operation ends `failed` or `cancelled`.
     * @throws UnexpectedOperationStatusException When a poll reports a status that is neither terminal nor transient.
     * @throws OperationTimedOutException When no terminal status arrives within `$maxPolls`.
     * @throws LakeviewRequestException
     */
    public function wait(int $maxPolls = self::DEFAULT_MAX_POLLS): OperationData
    {
        if ($maxPolls < 1) {
            throw new InvalidArgumentException(
                "wait() needs at least one poll; {$maxPolls} given."
            );
        }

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

            if ($poll < $maxPolls - 1) {
                $this->sleeper->sleep($this->pollWaitFor($data) * 1000);
            }
        }

        throw new OperationTimedOutException($this->id, $this->latest->status ?? '', $maxPolls);
    }

    /** @throws OperationFailedException */
    private function resolveTerminal(OperationData $data): OperationData
    {
        if ($data->isSuccessful()) {
            return $data;
        }

        throw OperationFailedException::fromOperation($data);
    }

    private function pollWaitFor(OperationData $data): int
    {
        $hint = $data->pollAfterSeconds;

        $wait = ($hint !== null && $hint > 0) ? $hint : self::DEFAULT_POLL_AFTER_SECONDS;

        return min($wait, self::MAX_POLL_AFTER_SECONDS);
    }
}
