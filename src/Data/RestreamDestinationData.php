<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A place a live stream's feed is also pushed to. The stream key is never read back:
 * `$keySet` is always true. `$state` is `idle`, `pushing` or `failing`, and
 * `$failureReason` says why the last push failed.
 */
final readonly class RestreamDestinationData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $label,
        public string $platform,
        public string $url,
        public bool $keySet,
        public string $state,
        public ?string $failureReason,
        public string $stateChangedAt,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        return self::fromAttributes((string) $data['id'], new WireAttributes((array) ($data['attributes'] ?? [])));
    }

    /** The live stream lists its destinations as flat objects that carry their `id`. */
    public static function fromAttributes(string $id, WireAttributes $attrs): self
    {
        return new self(
            id: $id,
            label: $attrs->string('label'),
            platform: $attrs->string('platform'),
            url: $attrs->string('url'),
            keySet: $attrs->bool('key_set'),
            state: $attrs->string('state'),
            failureReason: $attrs->nullableString('failure_reason'),
            stateChangedAt: $attrs->string('state_changed_at'),
        );
    }
}
