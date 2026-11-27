<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class ViewerRowData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $viewerRef,
        public int $liveSecondsWatched,
        public int $onDemandSecondsWatched,
        public ?string $changedAt,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            viewerRef: $attrs->requiredString('viewer_ref'),
            liveSecondsWatched: $attrs->requiredInt('live_seconds_watched'),
            onDemandSecondsWatched: $attrs->requiredInt('on_demand_seconds_watched'),
            changedAt: $attrs->nullableString('changed_at'),
        );
    }
}
