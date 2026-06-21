<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for an Import: the operation that ingests a Video from a caller-owned
 * URL. The server projects it as a JSON:API `operations` resource whose
 * `attributes.type` is `import`.
 *
 * Lifecycle is reported through `status` (the same operation lifecycle as
 * {@see OperationData}). Import-specific outcome counts live under
 * `attributes.rollup` and are surfaced here as the flat `$rollup*` fields. The
 * `pollAfterSeconds` hint is read from the top-level document `meta` since the
 * import resource carries no per-attribute poll hint. All JSON:API knowledge
 * lives only in {@see fromJsonApi()}.
 */
class ImportData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly string $status,
        public readonly ?int $rollupTotal,
        public readonly ?int $rollupLanded,
        public readonly ?int $rollupFailed,
        public readonly ?int $rollupSkipped,
        public readonly ?int $pollAfterSeconds,
    ) {}

    /**
     * Flatten a JSON:API import operation document into a flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     * @param  array<string, mixed>  $documentMeta  The top-level `meta` object; supplies `poll_after_seconds`.
     */
    public static function fromJsonApi(array $data, array $documentMeta = []): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        /** @var array<string, mixed> $rollup */
        $rollup = is_array($attrs['rollup'] ?? null) ? $attrs['rollup'] : [];

        $pollAfter = $documentMeta['poll_after_seconds'] ?? null;

        return new self(
            id: (string) ($data['id'] ?? ''),
            type: (string) ($attrs['type'] ?? ''),
            status: (string) ($attrs['status'] ?? ''),
            rollupTotal: isset($rollup['total']) ? (int) $rollup['total'] : null,
            rollupLanded: isset($rollup['landed']) ? (int) $rollup['landed'] : null,
            rollupFailed: isset($rollup['failed']) ? (int) $rollup['failed'] : null,
            rollupSkipped: isset($rollup['skipped']) ? (int) $rollup['skipped'] : null,
            pollAfterSeconds: $pollAfter !== null ? (int) $pollAfter : null,
        );
    }
}
