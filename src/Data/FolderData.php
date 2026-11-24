<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The server omits relationships unless the request sends `?include=`, so
 * `$subfolders` and `$videos` are empty on a plain GET and on every list.
 * `$parentId` is null for a top-level folder. Only `folders()->get()` fills
 * `$subfoldersCount` and `$videosCount`; they are null on every list.
 */
final readonly class FolderData
{
    use IndexesIncluded;
    use SerializesToArray;

    /**
     * @param  list<FolderData>  $subfolders
     * @param  list<VideoData>  $videos
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?int $parentId,
        public ?string $createdAt,
        public ?string $updatedAt,
        public array $subfolders = [],
        public array $videos = [],
        public ?int $subfoldersCount = null,
        public ?int $videosCount = null,
        public ?int $teamId = null,
        public ?CreatedByData $createdBy = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $included
     * @param  array<string, mixed>  $meta  The top-level `meta` of the show response.
     */
    public static function fromJsonApi(array $data, array $included = [], array $meta = []): self
    {
        $counts = new WireAttributes($meta);

        $attrs = WireAttributes::ofResource($data);

        /** @var array<string, mixed> $relationships */
        $relationships = $data['relationships'] ?? [];

        // `included` can also hold the parent folder, so only the resources named
        // in each relationship are hydrated, not every folder or video in it.
        $includedIndex = self::indexIncluded($included);

        $subfolders = [];
        foreach (array_column((array) ($relationships['subfolders']['data'] ?? []), 'id') as $rid) {
            if (isset($includedIndex['folders'][(string) $rid])) {
                $subfolders[] = self::fromJsonApi($includedIndex['folders'][(string) $rid]);
            }
        }

        $videos = [];
        foreach (array_column((array) ($relationships['videos']['data'] ?? []), 'id') as $rid) {
            if (isset($includedIndex['videos'][(string) $rid])) {
                $videos[] = VideoData::fromJsonApi($includedIndex['videos'][(string) $rid]);
            }
        }

        return new self(
            id: $attrs->id(),
            name: $attrs->string('name'),
            parentId: $attrs->nullableInt('parent_id'),
            createdAt: $attrs->nullableString('created_at'),
            updatedAt: $attrs->nullableString('updated_at'),
            subfolders: $subfolders,
            videos: $videos,
            subfoldersCount: $counts->nullableInt('subfolders_count'),
            videosCount: $counts->nullableInt('videos_count'),
            teamId: $attrs->nullableInt('team_id'),
            createdBy: CreatedByData::fromAttributes($attrs),
        );
    }
}
