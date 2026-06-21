<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * A video entry in an export manifest — metadata only, no objects.
 *
 * Objects for this video are the entries in the manifest's `objects` array
 * where `video_id` matches this video's `id`.
 */
class ExportVideoData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $title,
        public readonly ?string $description,
    ) {}

    /**
     * @param  array<string, mixed>  $video  A single entry from the manifest `videos` array.
     */
    public static function fromArray(array $video): self
    {
        return new self(
            id: (string) ($video['id'] ?? ''),
            title: isset($video['title']) && $video['title'] !== null ? (string) $video['title'] : null,
            description: isset($video['description']) && $video['description'] !== null ? (string) $video['description'] : null,
        );
    }
}
