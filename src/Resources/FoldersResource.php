<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\FolderData;
use Lakeview\Sdk\Data\FolderShareLinkData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Folders\CreateFolderRequest;
use Lakeview\Sdk\Requests\Folders\CreateFolderShareLinkRequest;
use Lakeview\Sdk\Requests\Folders\DeleteFolderRequest;
use Lakeview\Sdk\Requests\Folders\DeleteFolderShareLinkRequest;
use Lakeview\Sdk\Requests\Folders\GetFolderRequest;
use Lakeview\Sdk\Requests\Folders\ListFolderShareLinksRequest;
use Lakeview\Sdk\Requests\Folders\ListFoldersRequest;
use Lakeview\Sdk\Requests\Folders\MoveFolderRequest;
use Lakeview\Sdk\Requests\Folders\UpdateFolderRequest;
use Saloon\Http\BaseResource;

class FoldersResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * The server pages this list, 25 folders a page. This method asks for every
     * page and returns them as one list, like the other list methods.
     *
     * `$parentId` picks which folders come back:
     * - false (the default): every folder, at any depth.
     * - null: only the top-level folders.
     * - an id: only the folders directly inside that folder.
     *
     * @return list<FolderData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function list(int|false|null $parentId = false): array
    {
        return $this->sendForAllPages(fn (): ListFoldersRequest => new ListFoldersRequest, ['filter[parent_id]' => $parentId], FolderData::class);
    }

    /**
     * Without `$include`, `subfolders` and `videos` come back empty.
     *
     * @param  array<string>  $include  Relationships to include: 'subfolders', 'videos'. The server
     *                                  also takes 'parent', but FolderData keeps only `parentId`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $folderId, array $include = []): FolderData
    {
        $request = new GetFolderRequest($folderId);

        if ($include !== []) {
            $request->query()->add('include', implode(',', $include));
        }

        return $this->sendFor($request, FolderData::class);
    }

    /**
     * Leave out `parent_id` (or pass null) for a top-level folder. If a folder with
     * this name already exists under that parent, you get that folder back.
     *
     * @param  array{name: string, parent_id?: ?int}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function create(array $attributes): FolderData
    {
        return $this->sendFor(new CreateFolderRequest($attributes), FolderData::class);
    }

    /**
     * Renames the folder. Use move() to change its parent.
     *
     * @param  array{name: string}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function update(string $folderId, array $attributes): FolderData
    {
        return $this->sendFor(new UpdateFolderRequest($folderId, $attributes), FolderData::class);
    }

    /**
     * Moves the folder, with everything in it, under `$parentId`. Null moves it to the top level.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function move(string $folderId, ?int $parentId): FolderData
    {
        return $this->sendFor(new MoveFolderRequest($folderId, ['parent_id' => $parentId]), FolderData::class);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $folderId): void
    {
        $this->connector->send(new DeleteFolderRequest($folderId))->throw();
    }

    /**
     * Only the active links. A listed link has no `url`: it is shown once, when created.
     *
     * @return list<FolderShareLinkData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function shareLinks(string $folderId): array
    {
        return $this->sendForList(new ListFolderShareLinksRequest($folderId), FolderShareLinkData::class);
    }

    /**
     * Lets anyone with the link watch every video in this folder and in the folders
     * inside it, without signing in. Videos moved in or out later are covered or not
     * from that moment. `expiry` is one of `1h`, `24h`, `7d`, `30d` or `none`. Only
     * this response carries the link's `url`. Store it now: it can't be read again.
     *
     * @param  array{expiry: string, label?: ?string}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function createShareLink(string $folderId, array $attributes): FolderShareLinkData
    {
        return $this->sendFor(new CreateFolderShareLinkRequest($folderId, $attributes), FolderShareLinkData::class);
    }

    /**
     * The link stops working at once for every video under the folder. Revoking
     * twice is harmless.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function revokeShareLink(string $shareLinkId): void
    {
        $this->connector->send(new DeleteFolderShareLinkRequest($shareLinkId))->throw();
    }
}
