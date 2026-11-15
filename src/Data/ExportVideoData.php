<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A video's files are the manifest `objects` whose `video_id` matches this `id`.
 */
final readonly class ExportVideoData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public ?string $title,
        public ?string $description,
    ) {}

    /** @param  array<string, mixed>  $video */
    public static function fromArray(array $video): self
    {
        return new self(
            id: (string) ($video['id'] ?? ''),
            title: isset($video['title']) ? (string) $video['title'] : null,
            description: isset($video['description']) ? (string) $video['description'] : null,
        );
    }
}
