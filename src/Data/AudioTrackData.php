<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

class AudioTrackData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $id,
        public readonly string $key,
        public readonly ?string $label,
        public readonly ?string $language,
        public readonly bool $isPrimary,
        public readonly bool $isPlayable,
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
