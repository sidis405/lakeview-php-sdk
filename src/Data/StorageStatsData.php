<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `ledgerBytes` is authoritative. `levelBytes` is a denormalized counter that a
 * daily reconcile brings back in line.
 */
class StorageStatsData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $id,
        public readonly ?int $levelBytes,
        public readonly ?int $ledgerBytes,
        public readonly ?int $driftBytes,
        public readonly ?bool $inSync,
        public readonly ?string $syncedAt,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) $data['id'],
            levelBytes: isset($attrs['level_bytes']) ? (int) $attrs['level_bytes'] : null,
            ledgerBytes: isset($attrs['ledger_bytes']) ? (int) $attrs['ledger_bytes'] : null,
            driftBytes: isset($attrs['drift_bytes']) ? (int) $attrs['drift_bytes'] : null,
            inSync: isset($attrs['in_sync']) ? (bool) $attrs['in_sync'] : null,
            syncedAt: isset($attrs['synced_at']) ? (string) $attrs['synced_at'] : null,
        );
    }
}
