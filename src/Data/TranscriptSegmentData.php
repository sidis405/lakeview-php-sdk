<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class TranscriptSegmentData
{
    use SerializesToArray;

    public function __construct(
        public int $id,
        public float $start,
        public float $end,
        public string $text,
        public ?string $speaker,
        public ?string $speakerName,
    ) {}

    /** @param array<string, mixed> $segment */
    public static function fromArray(array $segment): self
    {
        $wire = new WireAttributes($segment);

        return new self(
            id: $wire->int('id'),
            start: $wire->float('start'),
            end: $wire->float('end'),
            text: $wire->string('text'),
            speaker: $wire->sentNullableString('speaker'),
            speakerName: $wire->sentNullableString('speaker_name'),
        );
    }
}
