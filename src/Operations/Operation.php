<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Operations;

use InvalidArgumentException;
use Lakeview\Sdk\Concerns\PacesOperationPolls;
use Lakeview\Sdk\Concerns\PausesWithJitter;
use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;
use Lakeview\Sdk\Requests\Operations\GetOperationRequest;
use Saloon\Http\Connector;

final class Operation
{
    use PacesOperationPolls;
    use PausesWithJitter;
    use SendsTypedRequests;

    private ?OperationData $latest = null;

    public function __construct(
        private readonly Connector $connector,
        public readonly string $id,
    ) {}

    public static function fromData(Connector $connector, OperationData $operation): self
    {
        $tracked = new self($connector, $operation->id);
        $tracked->latest = $operation;

        return $tracked;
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
                $this->pause($this->pollWaitFor($data) * 1000);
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
}
