<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for the account usage resource.
 *
 * Projects the JSON:API `account-usage` envelope onto flat properties. The
 * `meters` carry the billed-capacity lines (storage, processing, semantic
 * searches) with their plan caps as read from the usage counters; `liveStreaming`
 * surfaces the only declared entitlement flag. All JSON:API knowledge lives only
 * in {@see fromJsonApi()}.
 */
class UsageStatsData extends Data
{
    /**
     * @param  array<int, array<string, mixed>>  $meters  Billed-capacity meter lines with their caps.
     */
    public function __construct(
        public readonly string $id,
        public readonly array $meters,
        public readonly ?bool $liveStreaming,
    ) {}

    /**
     * Flatten a JSON:API `account-usage` resource object into a flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        /** @var array<string, mixed> $entitlements */
        $entitlements = $attrs['entitlements'] ?? [];

        return new self(
            id: (string) $data['id'],
            meters: array_values((array) ($attrs['meters'] ?? [])),
            liveStreaming: isset($entitlements['live_streaming']) ? (bool) $entitlements['live_streaming'] : null,
        );
    }
}
