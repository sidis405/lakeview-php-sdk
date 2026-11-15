<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `url` is presigned on read and changes with every manifest fetch. `key` does
 * not, so it is the object's durable identity.
 *
 * `type` and `language` are null except for AI-generated artifacts.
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
        return new self(
            videoId: (string) ($object['video_id'] ?? ''),
            kind: (string) ($object['kind'] ?? ''),
            type: isset($object['type']) ? (string) $object['type'] : null,
            language: isset($object['language']) ? (string) $object['language'] : null,
            key: (string) ($object['key'] ?? ''),
            url: (string) ($object['url'] ?? ''),
        );
    }
}
