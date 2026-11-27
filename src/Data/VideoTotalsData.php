<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * @phpstan-type Totals array{viewers: int, plays: int, minutesWatched: float, completionRate: float, averagePercentWatched: float}
 * @phpstan-type LiveTotals array{viewers: int, plays: int, minutesWatched: float, completionRate: ?float, averagePercentWatched: ?float}
 */
final readonly class VideoTotalsData
{
    use SerializesToArray;

    /**
     * @param  LiveTotals  $live
     * @param  Totals  $onDemand
     * @param  Totals  $whole
     */
    public function __construct(
        public string $id,
        public array $live,
        public array $onDemand,
        public array $whole,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);
        $live = $attrs->object('live');

        return new self(
            id: $attrs->id(),
            live: [
                ...self::counts($live),
                'completionRate' => $live->nullableFloat('completion_rate'),
                'averagePercentWatched' => $live->nullableFloat('average_percent_watched'),
            ],
            onDemand: self::totals($attrs->object('on_demand')),
            whole: self::totals($attrs->object('whole')),
        );
    }

    /** @return Totals */
    private static function totals(WireAttributes $attrs): array
    {
        return [
            ...self::counts($attrs),
            'completionRate' => $attrs->requiredFloat('completion_rate'),
            'averagePercentWatched' => $attrs->requiredFloat('average_percent_watched'),
        ];
    }

    /** @return array{viewers: int, plays: int, minutesWatched: float} */
    private static function counts(WireAttributes $attrs): array
    {
        return [
            'viewers' => $attrs->requiredInt('viewers'),
            'plays' => $attrs->requiredInt('plays'),
            'minutesWatched' => $attrs->requiredFloat('minutes_watched'),
        ];
    }
}
