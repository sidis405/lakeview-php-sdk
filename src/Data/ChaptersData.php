<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `id` is the Video's id: a Video has one chapter list.
 */
final readonly class ChaptersData
{
    use SerializesToArray;

    /** @param  list<ChapterData>  $chapters  In time order. Empty when the Video has none. */
    public function __construct(
        public string $id,
        public array $chapters,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            chapters: array_values(array_map(ChapterData::fromArray(...), $attrs->array('chapters'))),
        );
    }
}
