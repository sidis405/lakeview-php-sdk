<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for an Operation resource: the async handle the API hands back for a
 * long-running mutation (transcode, import, export). It is the projection of the
 * JSON:API `operations` document onto flat, typed fields.
 *
 * The server reports lifecycle through `status`. Terminal statuses are
 * `succeeded`, `failed`, and `cancelled`; `queued` and `running` are not terminal
 * and a caller polls until one of the terminal states is reached. The
 * `pollAfterSeconds` hint is the minimum the caller should wait before the next
 * poll: it comes from `data.attributes.poll_after_seconds`, falling back to the
 * top-level document `meta.poll_after_seconds` when the attribute is null.
 *
 * `result` is left as a flexible array because its shape varies by operation
 * type (a transcode reports rendition and asset counts, an export reports a
 * manifest, and so on). Consumers read into it by key rather than through fixed
 * properties.
 */
class OperationData extends Data
{
    /**
     * @param  array<string, mixed>|null  $progressStages  Stage map from data.attributes.progress.stages.
     * @param  array<string, mixed>|null  $result  The success payload from data.attributes.result; shape varies by operation type.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly string $status,
        public readonly ?int $progressPercentage,
        public readonly ?array $progressStages,
        public readonly ?array $result,
        public readonly ?string $errorClass,
        public readonly ?string $errorReason,
        public readonly ?int $pollAfterSeconds,
    ) {}

    /**
     * Flatten a JSON:API `operations` single-resource document into a flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     * @param  array<string, mixed>  $documentMeta  The top-level `meta` object; supplies `poll_after_seconds` when the attribute is null.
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

        // The per-attribute hint is authoritative; the document meta is the
        // fallback the wire contract defines when the attribute is null.
        $pollAfter = $attrs['poll_after_seconds'] ?? null;
        if ($pollAfter === null) {
            $pollAfter = $documentMeta['poll_after_seconds'] ?? null;
        }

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
        );
    }

    /**
     * Whether the Operation has reached a terminal state and will not change
     * again. Terminal means `succeeded`, `failed`, or `cancelled`.
     */
    public function isTerminal(): bool
    {
        return in_array($this->status, ['succeeded', 'failed', 'cancelled'], true);
    }

    /**
     * Whether the Operation is still in progress and worth polling again.
     * Transient means `queued` or `running`. A status that is neither transient
     * nor terminal (for example an empty status from a degraded response) is
     * unknown, and the caller should fail fast rather than keep polling.
     */
    public function isTransient(): bool
    {
        return in_array($this->status, ['queued', 'running'], true);
    }

    /**
     * Whether the Operation finished successfully.
     */
    public function isSuccessful(): bool
    {
        return $this->status === 'succeeded';
    }
}
