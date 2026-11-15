<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Trust `ledgerBytes`: it is the exact total. `levelBytes` is a running counter kept for
 * speed. It can drift, and a daily job brings it back in line.
 */
final readonly class StorageStatsData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public ?int $levelBytes,
        public ?int $ledgerBytes,
        public ?int $driftBytes,
        public ?bool $inSync,
        public ?string $syncedAt,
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
