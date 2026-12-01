<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Viewing counts of a Video, on demand or live and on demand together. Both rates are
 * from 0 to 1.
 */
final readonly class ViewingTotalsData
{
    use SerializesToArray;

    public function __construct(
        public int $viewers,
        public int $plays,
        public float $minutesWatched,
        public float $completionRate,
        public float $averagePercentWatched,
    ) {}

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $wire = new WireAttributes($data);

        return new self(
            viewers: $wire->int('viewers'),
            plays: $wire->int('plays'),
            minutesWatched: $wire->float('minutes_watched'),
            completionRate: $wire->float('completion_rate'),
            averagePercentWatched: $wire->float('average_percent_watched'),
        );
    }
}
