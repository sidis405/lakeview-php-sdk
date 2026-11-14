<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `url` is presigned on read and changes with every manifest fetch. `key` does
 * not, so it is the object's durable identity.
 *
 * `type` and `language` are null except for AI-generated artifacts.
 */
class ExportObjectData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $videoId,
        public readonly string $kind,
        public readonly ?string $type,
        public readonly ?string $language,
        public readonly string $key,
        public readonly string $url,
    ) {}

    /**
     * @param  array<string, mixed>  $object
     */
    public static function fromArray(array $object): self
    {
        return new self(
            videoId: (string) ($object['video_id'] ?? ''),
            kind: (string) ($object['kind'] ?? ''),
            type: isset($object['type']) && $object['type'] !== null ? (string) $object['type'] : null,
            language: isset($object['language']) && $object['language'] !== null ? (string) $object['language'] : null,
            key: (string) ($object['key'] ?? ''),
            url: (string) ($object['url'] ?? ''),
        );
    }
}
