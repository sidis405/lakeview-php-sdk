<?php

declare(strict_types=1);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function folderResource(string $id = '7', string $name = 'drafts', ?int $parentId = null, array $overrides = []): array
{
    return array_merge([
        'id' => $id,
        'type' => 'folders',
        'attributes' => [
            'name' => $name,
            'parent_id' => $parentId,
            'team_id' => 42,
            'created_by' => ['type' => 'api_key', 'id' => 7],
            'created_at' => '2025-01-15T10:00:00Z',
            'updated_at' => '2025-01-15T10:05:00Z',
        ],
    ], $overrides);
}

/**
 * One page of the folder list, with the pagination fields the server always sends.
 *
 * @param  list<array<string, mixed>>  $folders
 * @return array<string, mixed>
 */
function folderListPage(array $folders, int $page = 1, int $lastPage = 1): array
{
    return listPage($folders, $page, $lastPage, 'https://lakeview.test/api/v1/folders');
}

/**
 * A folder share link as the list returns it. Pass a url to get the one-time create response.
 *
 * @return array<string, mixed>
 */
function folderShareLinkResource(string $id = 'fsl-1', ?string $url = null): array
{
    $attributes = [
        'label' => 'Team review',
        'team_id' => 42,
        'created_by' => ['type' => 'api_key', 'id' => 7],
        'status' => 'active',
        'expires_at' => null,
        'last_accessed_at' => '2026-07-02T09:00:00Z',
        'created_at' => '2026-07-01T09:00:00Z',
    ];

    if ($url !== null) {
        $attributes['url'] = $url;
    }

    return ['id' => $id, 'type' => 'folder-share-links', 'attributes' => $attributes];
}
