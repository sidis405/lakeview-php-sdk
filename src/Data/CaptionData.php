<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * One WebVTT Caption file of a Video's playback. `url` carries the same Playback Token as the
 * other playback URLs, so it expires with them.
 */
final readonly class CaptionData
{
    use SerializesToArray;

    public function __construct(
        public string $language,
        public string $label,
        public string $url,
    ) {}

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $wire = new WireAttributes($data);

        return new self(
            language: $wire->string('language'),
            label: $wire->string('label'),
            url: $wire->string('url'),
        );
    }
}
