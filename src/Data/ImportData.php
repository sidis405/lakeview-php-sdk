<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `pollAfterSeconds` comes from the document `meta` because the import resource
 * has no per-attribute poll hint.
 */
class ImportData
{
    use SerializesToArray;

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
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $documentMeta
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
