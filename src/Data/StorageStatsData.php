<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for the account storage sync status resource.
 *
 * Projects the JSON:API `storage-status` envelope onto flat properties. The
 * denormalized counter (`level_bytes`), the authoritative ledger sum
 * (`ledger_bytes`), their difference (`drift_bytes`), and whether the two agree
 * (`in_sync`) let a caller observe any counter drift the daily reconcile
 * corrects. All JSON:API knowledge lives only in {@see fromJsonApi()}.
 */
class StorageStatsData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly ?int $levelBytes,
        public readonly ?int $ledgerBytes,
        public readonly ?int $driftBytes,
        public readonly ?bool $inSync,
        public readonly ?string $syncedAt,
    ) {}

    /**
     * Flatten a JSON:API `storage-status` resource object into a flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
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
