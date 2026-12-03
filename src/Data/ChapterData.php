<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Times are in seconds from the start of the Video. A chapter ends where the next one
 * starts, and the last one ends with the Video.
 */
final readonly class ChapterData
{
    use SerializesToArray;

    public function __construct(
        public float $start,
        public float $end,
        public string $title,
        public ?string $description,
    ) {}

    /** @param  array<string, mixed>  $chapter */
    public static function fromArray(array $chapter): self
    {
        $wire = new WireAttributes($chapter);

        return new self(
            start: $wire->float('start'),
            end: $wire->float('end'),
            title: $wire->string('title'),
            description: $wire->nullableString('description'),
        );
    }
}
