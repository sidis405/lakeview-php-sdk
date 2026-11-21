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
        $attrs = new WireAttributes((array) ($data['attributes'] ?? []));

        return new self(
            id: (string) $data['id'],
            levelBytes: $attrs->nullableInt('level_bytes'),
            ledgerBytes: $attrs->nullableInt('ledger_bytes'),
            driftBytes: $attrs->nullableInt('drift_bytes'),
            inSync: $attrs->nullableBool('in_sync'),
            syncedAt: $attrs->nullableString('synced_at'),
        );
    }
}
