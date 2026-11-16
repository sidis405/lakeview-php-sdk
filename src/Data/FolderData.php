<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The server omits relationships unless the request sends `?include=`, so
 * `$subfolders` and `$videos` are empty on a plain GET and on every list.
 * `$parentId` is null for a top-level folder.
 */
final readonly class FolderData
{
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
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $included
     */
    public static function fromJsonApi(array $data, array $included = []): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        /** @var array<string, mixed> $relationships */
        $relationships = $data['relationships'] ?? [];

        // `included` can also hold the parent folder, so only the resources named
        // in each relationship are hydrated, not every folder or video in it.
        /** @var array<string, array<string, array<string, mixed>>> $includedIndex */
        $includedIndex = [];
        foreach ($included as $resource) {
            $type = (string) ($resource['type'] ?? '');
            $rid = (string) ($resource['id'] ?? '');
            if ($type !== '' && $rid !== '') {
                $includedIndex[$type][$rid] = $resource;
            }
        }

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
            id: (string) $data['id'],
            name: (string) ($attrs['name'] ?? ''),
            parentId: isset($attrs['parent_id']) ? (int) $attrs['parent_id'] : null,
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
            updatedAt: isset($attrs['updated_at']) ? (string) $attrs['updated_at'] : null,
            subfolders: $subfolders,
            videos: $videos,
        );
    }
}
