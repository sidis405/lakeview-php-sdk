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
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) ($data['id'] ?? ''),
            key: (string) ($attrs['key'] ?? ''),
            label: isset($attrs['label']) ? (string) $attrs['label'] : null,
            language: isset($attrs['language']) ? (string) $attrs['language'] : null,
            isPrimary: (bool) ($attrs['is_primary'] ?? false),
            isPlayable: (bool) ($attrs['is_playable'] ?? false),
        );
    }
}
