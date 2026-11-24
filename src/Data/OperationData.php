<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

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
        public string $status,
        public ?int $progressPercentage,
        public ?array $progressStages,
        public ?array $result,
        public ?string $errorClass,
        public ?string $errorReason,
        public ?int $pollAfterSeconds,
        public ?string $statusReason = null,
        public ?int $teamId = null,
        public ?CreatedByData $createdBy = null,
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
        $pollAfter = $attrs->raw('poll_after_seconds');
        $pollAfter ??= $documentMeta['poll_after_seconds'] ?? null;

        return new self(
            id: (string) ($data['id'] ?? ''),
            type: $attrs->string('type'),
            status: $attrs->string('status'),
            progressPercentage: $progress->nullableInt('percentage'),
            progressStages: $progress->nullableArray('stages'),
            result: $attrs->nullableArray('result'),
            errorClass: $error->nullableString('class'),
            errorReason: $error->nullableString('reason'),
            pollAfterSeconds: $pollAfter !== null ? (int) $pollAfter : null,
            statusReason: $attrs->nullableString('status_reason'),
            teamId: $attrs->nullableInt('team_id'),
            createdBy: CreatedByData::fromAttributes($attrs),
        );
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, ['succeeded', 'failed', 'cancelled'], true);
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'succeeded';
    }
}
