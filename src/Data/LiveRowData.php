<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A Live Row: one Live Stream's viewing totals for one finished UTC day.
 * `$completionRate` and `$averagePercentWatched` are shares from 0 to 1, and null
 * until the live has ended. `$recordingVideoId` is the Video the live was recorded
 * to, null until it has a recording. The replay counts on that Video's Daily Rows.
 */
final readonly class LiveRowData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $liveStreamId,
        public ?string $recordingVideoId,
        public string $date,
        public int $plays,
        public int $loads,
        public int $viewers,
        public float $minutesWatched,
        public ?float $completionRate,
        public ?float $averagePercentWatched,
        public ?string $changedAt,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            liveStreamId: $attrs->string('live_stream_id'),
            recordingVideoId: $attrs->nullableString('recording_video_id'),
            date: $attrs->string('date'),
            plays: $attrs->int('plays'),
            loads: $attrs->int('loads'),
            viewers: $attrs->int('viewers'),
            minutesWatched: $attrs->float('minutes_watched'),
            completionRate: $attrs->nullableFloat('completion_rate'),
            averagePercentWatched: $attrs->nullableFloat('average_percent_watched'),
            changedAt: $attrs->nullableString('changed_at'),
        );
    }
}
