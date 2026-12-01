<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * An Audio Track as the player sees it. The one with `isDefault` plays first.
 */
final readonly class PlaybackAudioTrackData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $key,
        public ?string $label,
        public ?string $language,
        public bool $isDefault,
    ) {}

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $wire = new WireAttributes($data);

        return new self(
            id: $wire->string('id'),
            key: $wire->string('key'),
            label: $wire->nullableString('label'),
            language: $wire->nullableString('language'),
            isDefault: $wire->bool('is_default'),
        );
    }
}
