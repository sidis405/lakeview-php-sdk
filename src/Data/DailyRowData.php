<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A Daily Row: one Video's viewing totals for one finished UTC day. `$completionRate` and
 * `$averagePercentWatched` are shares from 0 to 1. `$customFields` holds the Video's
 * values as they are now, not as they were on that day.
 */
final readonly class DailyRowData
{
    use SerializesToArray;

    /** @param  array<string, mixed>  $customFields */
    public function __construct(
        public string $id,
        public string $videoId,
        public string $date,
        public int $plays,
        public int $loads,
        public int $viewers,
        public float $minutesWatched,
        public float $completionRate,
        public float $averagePercentWatched,
        public ?string $changedAt,
        public bool $videoDeleted,
        public array $customFields,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            videoId: $attrs->string('video_id'),
            date: $attrs->string('date'),
            plays: $attrs->int('plays'),
            loads: $attrs->int('loads'),
            viewers: $attrs->int('viewers'),
            minutesWatched: $attrs->float('minutes_watched'),
            completionRate: $attrs->float('completion_rate'),
            averagePercentWatched: $attrs->float('average_percent_watched'),
            changedAt: $attrs->nullableString('changed_at'),
            videoDeleted: $attrs->bool('video_deleted'),
            customFields: $attrs->array('custom_fields'),
        );
    }
}
