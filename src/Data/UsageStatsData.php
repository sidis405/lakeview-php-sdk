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
        $attrs = new WireAttributes((array) ($data['attributes'] ?? []));

        $entitlements = $attrs->object('entitlements');

        return new self(
            id: (string) $data['id'],
            meters: array_values($attrs->array('meters')),
            budget: $attrs->nullableArray('budget'),
            liveStreaming: $entitlements->nullableBool('live_streaming'),
        );
    }
}
