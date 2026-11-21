<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class AudioTrackData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $key,
        public ?string $label,
        public ?string $language,
        public bool $isPrimary,
        public bool $isPlayable,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = new WireAttributes((array) ($data['attributes'] ?? []));

        return new self(
            id: (string) ($data['id'] ?? ''),
            key: $attrs->string('key'),
            label: $attrs->nullableString('label'),
            language: $attrs->nullableString('language'),
            isPrimary: $attrs->bool('is_primary'),
            isPlayable: $attrs->bool('is_playable'),
        );
    }
}
