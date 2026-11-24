<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Lakeview\Sdk\Enums\OperationStatus;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;

/**
 * `$teamId` and `$createdBy` are set on an export's Operation only; the API leaves
 * them off every other Operation.
 */
final readonly class OperationData
{
    use SerializesToArray;

    /**
     * @param  array<string, mixed>|null  $progressStages
     * @param  array<string, mixed>|null  $result  Shape varies by operation type.
     */
    public function __construct(
        public string $id,
        public string $type,
        public OperationStatus $status,
        public ?int $progressPercentage,
        public ?array $progressStages,
        public ?array $result,
        public ?string $errorClass,
        public ?string $errorReason,
        public ?int $pollAfterSeconds,
        public ?string $statusReason,
        public ?int $teamId,
        public ?CreatedByData $createdBy,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $documentMeta
     */
    public static function fromJsonApi(array $data, array $documentMeta = []): self
    {
        $attrs = WireAttributes::ofResource($data);

        $progress = $attrs->object('progress');
        $error = $attrs->object('error');

        // The wire contract falls back to document meta when the attribute is null.
        $pollAfter = $attrs->nullableInt('poll_after_seconds') ?? new WireAttributes($documentMeta)->nullableInt('poll_after_seconds');

        return new self(
            id: $attrs->id(),
            type: $attrs->string('type'),
            status: OperationStatus::tryFrom($attrs->string('status'))
                ?? throw new UnexpectedOperationStatusException($attrs->id(), $attrs->string('status')),
            progressPercentage: $progress->nullableInt('percentage'),
            progressStages: $progress->nullableArray('stages'),
            result: $attrs->nullableArray('result'),
            errorClass: $error->nullableString('class'),
            errorReason: $error->nullableString('reason'),
            pollAfterSeconds: $pollAfter,
            statusReason: $attrs->nullableString('status_reason'),
            teamId: $attrs->nullableInt('team_id'),
            createdBy: $attrs->nullableInto('created_by', CreatedByData::fromArray(...)),
        );
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }

    public function isSuccessful(): bool
    {
        return $this->status === OperationStatus::Succeeded;
    }
}
