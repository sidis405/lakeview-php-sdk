<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * One Video's viewing totals for one finished UTC day. `$completionRate` and
 * `$averagePercentWatched` are shares from 0 to 1.
 */
final readonly class DailyStatData
{
    use SerializesToArray;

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
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = new WireAttributes((array) ($data['attributes'] ?? []));

        return new self(
            id: (string) $data['id'],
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
        );
    }
}
