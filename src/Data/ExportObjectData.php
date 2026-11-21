<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `url` is signed fresh on every manifest fetch, so it changes each time. `key` stays the
 * same, so use it to identify the object.
 *
 * `type` and `language` are null for the Source. An Asset carries its asset type in `type`
 * and its `language`, if it has one. A Rendition carries its resolution label in `type`.
 */
final readonly class ExportObjectData
{
    use SerializesToArray;

    public function __construct(
        public string $videoId,
        public string $kind,
        public ?string $type,
        public ?string $language,
        public string $key,
        public string $url,
    ) {}

    /**
     * @param  array<string, mixed>  $object
     */
    public static function fromArray(array $object): self
    {
        $wire = new WireAttributes($object);

        return new self(
            videoId: $wire->string('video_id'),
            kind: $wire->string('kind'),
            type: $wire->nullableString('type'),
            language: $wire->nullableString('language'),
            key: $wire->string('key'),
            url: $wire->string('url'),
        );
    }
}
