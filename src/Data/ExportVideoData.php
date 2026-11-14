<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A video's objects are the manifest `objects` whose `video_id` matches `id`.
 */
class ExportVideoData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $id,
        public readonly ?string $title,
        public readonly ?string $description,
    ) {}

    /** @param  array<string, mixed>  $video */
    public static function fromArray(array $video): self
    {
        return new self(
            id: (string) ($video['id'] ?? ''),
            title: isset($video['title']) && $video['title'] !== null ? (string) $video['title'] : null,
            description: isset($video['description']) && $video['description'] !== null ? (string) $video['description'] : null,
        );
    }
}
