<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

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
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $documentMeta
     */
    public static function fromJsonApi(array $data, array $documentMeta = []): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        /** @var array<string, mixed> $progress */
        $progress = is_array($attrs['progress'] ?? null) ? $attrs['progress'] : [];

        $error = $attrs['error'] ?? null;
        $errorClass = is_array($error) && isset($error['class']) ? (string) $error['class'] : null;
        $errorReason = is_array($error) && isset($error['reason']) ? (string) $error['reason'] : null;

        // The wire contract falls back to document meta when the attribute is null.
        $pollAfter = $attrs['poll_after_seconds'] ?? null;
        $pollAfter ??= $documentMeta['poll_after_seconds'] ?? null;

        return new self(
            id: (string) ($data['id'] ?? ''),
            type: (string) ($attrs['type'] ?? ''),
            status: (string) ($attrs['status'] ?? ''),
            progressPercentage: isset($progress['percentage']) ? (int) $progress['percentage'] : null,
            progressStages: is_array($progress['stages'] ?? null) ? $progress['stages'] : null,
            result: is_array($attrs['result'] ?? null) ? $attrs['result'] : null,
            errorClass: $errorClass,
            errorReason: $errorReason,
            pollAfterSeconds: $pollAfter !== null ? (int) $pollAfter : null,
            statusReason: isset($attrs['status_reason']) ? (string) $attrs['status_reason'] : null,
        );
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, ['succeeded', 'failed', 'cancelled'], true);
    }

    /**
     * A status that is neither in progress nor finished (e.g. empty, from a broken
     * response) is unknown, and the caller should stop instead of polling again.
     */
    public function isTransient(): bool
    {
        return in_array($this->status, ['queued', 'running'], true);
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'succeeded';
    }
}
