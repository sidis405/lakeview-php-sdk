<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class DuplicateContentData
{
    use SerializesToArray;

    /** @param  ?DuplicateVideoData  $video  Null when no Video matches. */
    public function __construct(
        public string $id,
        public bool $duplicate,
        public ?DuplicateVideoData $video,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            duplicate: $attrs->bool('duplicate'),
            video: $attrs->nullableInto('video', DuplicateVideoData::fromArray(...)),
        );
    }
}
