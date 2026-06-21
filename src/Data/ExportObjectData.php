<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * A single object entry in an export manifest.
 *
 * The durable identity of an object across manifest re-fetches is its `key` —
 * the storage path under the account prefix. The `url` is a presigned GET
 * signed on read, so it changes with every manifest fetch; the key does not.
 *
 * `type` and `language` are present for AI-generated artifacts (transcripts,
 * summaries) and are `null` for source files and renditions. `kind` classifies
 * the object (`source`, `poster`, `rendition`, `transcript`, etc.).
 */
class ExportObjectData extends Data
{
    public function __construct(
        public readonly string $videoId,
        public readonly string $kind,
        public readonly ?string $type,
        public readonly ?string $language,
        public readonly string $key,
        public readonly string $url,
    ) {}

    /**
     * @param  array<string, mixed>  $object  A single entry from the manifest `objects` array.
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
