<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Stored Videos played on Lakeview's server clock by the regular player: a premiere is one
 * Video at `startsAt`, a 24/7 channel (`loops`) a list that starts again after its last
 * Video. A playlist (`clock` false) has no clock: each viewer plays it from its first Video,
 * and it is `playing` from the moment it is made. `status` is `scheduled`, `playing`, `ended` or `cancelled`. `label` is shown where
 * a live stream shows its LIVE pill; null shows "Pre-recorded". `items` lists only the Videos
 * that can play now, each with the duration in milliseconds the clock uses.
 */
final readonly class ScreeningData
{
    use SerializesToArray;

    /**
     * @param  list<array{videoId: string, durationMs: int}>  $items
     */
    public function __construct(
        public string $id,
        public string $title,
        public ?string $label,
        public string $status,
        public string $startsAt,
        public ?string $endedAt,
        public bool $loops,
        public array $items,
        public bool $clock = true,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            title: $attrs->string('title'),
            label: $attrs->nullableString('label'),
            status: $attrs->string('status'),
            startsAt: $attrs->string('starts_at'),
            endedAt: $attrs->nullableString('ended_at'),
            loops: $attrs->bool('loops'),
            items: array_values(array_map(self::item(...), $attrs->array('items'))),
            clock: $attrs->bool('clock'),
        );
    }

    /** @return array{videoId: string, durationMs: int} */
    private static function item(mixed $item): array
    {
        $wire = new WireAttributes((array) $item);

        return ['videoId' => $wire->string('video_id'), 'durationMs' => $wire->int('duration_ms')];
    }
}
