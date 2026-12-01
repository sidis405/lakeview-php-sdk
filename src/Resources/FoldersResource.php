<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\FolderData;
use Lakeview\Sdk\Data\FolderShareLinkData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\ListPagingException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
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
     * Every folder, at any depth. The server pages this list, 25 folders a page;
     * this method asks for every page and returns them as one list, like the other
     * list methods.
     *
     * A list that gets shorter between pages is read again, but adds and deletes
     * between the same two pages, or a reorder, can still hide or misorder an item.
     *
     * @return list<FolderData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     * @throws ListPagingException When a page has no items before the last page, or the list keeps changing (retryable).
     */
    public function list(): array
    {
        return $this->sendForAllPages(fn (): ListFoldersRequest => new ListFoldersRequest(false));
    }

    /**
     * Only the folders with no parent, every page as one list.
     *
     * A list that gets shorter between pages is read again, but adds and deletes
     * between the same two pages, or a reorder, can still hide or misorder an item.
     *
     * @return list<FolderData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     * @throws ListPagingException When a page has no items before the last page, or the list keeps changing (retryable).
     */
    public function topLevel(): array
    {
        return $this->sendForAllPages(fn (): ListFoldersRequest => new ListFoldersRequest(null));
    }

    /**
     * Only the folders directly inside folder `$parentId`, every page as one list.
     *
     * A list that gets shorter between pages is read again, but adds and deletes
     * between the same two pages, or a reorder, can still hide or misorder an item.
     *
     * @return list<FolderData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     * @throws ListPagingException When a page has no items before the last page, or the list keeps changing (retryable).
     */
    public function inside(int|string $parentId): array
    {
        return $this->sendForAllPages(fn (): ListFoldersRequest => new ListFoldersRequest($parentId));
    }

    /**
     * Without `$include`, `subfolders` and `videos` come back empty.
     *
     * @param  array<string>  $include  Relationships to include: 'subfolders', 'videos'. The server
     *                                  also takes 'parent', but FolderData keeps only `parentId`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function get(string $folderId, array $include = []): FolderData
    {
        return $this->sendFor(new GetFolderRequest($folderId, $include));
    }

    /**
     * Leave out `parent_id` (or pass null) for a top-level folder. If a folder with
     * this name already exists under that parent, you get that folder back.
     *
     * @param  array{name: string, parent_id?: int|string|null}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function create(array $attributes): FolderData
    {
        return $this->sendFor(new CreateFolderRequest($attributes));
    }

    /**
     * Renames the folder. Use move() to change its parent.
     *
     * @param  array{name: string}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function update(string $folderId, array $attributes): FolderData
    {
        return $this->sendFor(new UpdateFolderRequest($folderId, $attributes));
    }

    /**
     * Moves the folder, with everything in it, under `$parentId`. Null moves it to the top level.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function move(string $folderId, int|string|null $parentId): FolderData
    {
        return $this->sendFor(new MoveFolderRequest($folderId, ['parent_id' => $parentId]));
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $folderId): void
    {
        $this->sendForNoContent(new DeleteFolderRequest($folderId));
    }

    /**
     * Only the active links. A listed link has no `url`: it is shown once, when created.
     *
     * @return list<FolderShareLinkData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function shareLinks(string $folderId): array
    {
        return $this->sendFor(new ListFolderShareLinksRequest($folderId));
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
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function createShareLink(string $folderId, array $attributes): FolderShareLinkData
    {
        return $this->sendFor(new CreateFolderShareLinkRequest($folderId, $attributes));
    }

    /**
     * The link stops working at once for every video under the folder. Revoking
     * twice is harmless.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function revokeShareLink(string $shareLinkId): void
    {
        $this->sendForNoContent(new DeleteFolderShareLinkRequest($shareLinkId));
    }
}
