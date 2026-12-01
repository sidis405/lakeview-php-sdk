<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Viewing counts of the Live Stream a Video was recorded from. The two rates are measured
 * against the live's length, so they are null until the first nightly count after it
 * ended, and always for a Video not recorded from a live.
 */
final readonly class LiveViewingTotalsData
{
    use SerializesToArray;

    public function __construct(
        public int $viewers,
        public int $plays,
        public float $minutesWatched,
        public ?float $completionRate,
        public ?float $averagePercentWatched,
    ) {}

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $wire = new WireAttributes($data);

        return new self(
            viewers: $wire->int('viewers'),
            plays: $wire->int('plays'),
            minutesWatched: $wire->float('minutes_watched'),
            completionRate: $wire->nullableFloat('completion_rate'),
            averagePercentWatched: $wire->nullableFloat('average_percent_watched'),
        );
    }
}
