<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `liveStreaming` is the only entitlement flag the server declares.
 */
final readonly class UsageStatsData
{
    use SerializesToArray;

    /**
     * @param  array<int, array<string, mixed>>  $meters
     * @param  array<string, mixed>|null  $budget
     */
    public function __construct(
        public string $id,
        public array $meters,
        public ?array $budget,
        public ?bool $liveStreaming,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        /** @var array<string, mixed> $entitlements */
        $entitlements = $attrs['entitlements'] ?? [];

        return new self(
            id: (string) $data['id'],
            meters: array_values((array) ($attrs['meters'] ?? [])),
            budget: isset($attrs['budget']) && is_array($attrs['budget']) ? $attrs['budget'] : null,
            liveStreaming: isset($entitlements['live_streaming']) ? (bool) $entitlements['live_streaming'] : null,
        );
    }
}
