<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class TranscriptData
{
    use SerializesToArray;

    /** @param list<TranscriptSegmentData> $segments */
    public function __construct(
        public string $id,
        public string $language,
        public int $version,
        public bool $rebuildsCaptions,
        public array $segments,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromJsonApi(array $data): self
    {
        $wire = WireAttributes::ofResource($data);

        return new self(
            id: $wire->id(),
            language: $wire->string('language'),
            version: $wire->int('version'),
            rebuildsCaptions: $wire->bool('rebuilds_captions'),
            segments: array_values(array_map(TranscriptSegmentData::fromArray(...), $wire->array('segments'))),
        );
    }
}
