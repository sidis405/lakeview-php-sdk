<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\CaptionTranslationData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\PlaybackData;
use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Data\TagData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Data\WatchLinkData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\ListPagingException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\Tags\ListTagsRequest;
use Lakeview\Sdk\Requests\Videos\ArchiveVideoRequest;
use Lakeview\Sdk\Requests\Videos\CreateVideoRequest;
use Lakeview\Sdk\Requests\Videos\CreateWatchLinkRequest;
use Lakeview\Sdk\Requests\Videos\DeleteVideoRequest;
use Lakeview\Sdk\Requests\Videos\DeleteWatchLinkRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoPlaybackRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoRequest;
use Lakeview\Sdk\Requests\Videos\ListVideoRenditionsRequest;
use Lakeview\Sdk\Requests\Videos\ListVideosRequest;
use Lakeview\Sdk\Requests\Videos\ListWatchLinksRequest;
use Lakeview\Sdk\Requests\Videos\MoveVideoToFolderRequest;
use Lakeview\Sdk\Requests\Videos\ReplaceVideoSourceRequest;
use Lakeview\Sdk\Requests\Videos\ReprocessVideoRequest;
use Lakeview\Sdk\Requests\Videos\RequestCaptionTranslationRequest;
use Lakeview\Sdk\Requests\Videos\RetryFailedVideoRequest;
use Lakeview\Sdk\Requests\Videos\UpdateVideoRequest;
use Saloon\Http\BaseResource;

class VideosResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * The server pages this list, newest first. This method asks for every page
     * and returns them as one list, like the other list methods.
     *
     * `$folderId` picks which videos come back:
     * - false (the default): every video.
     * - null: only the videos not in any folder.
     * - an id: only the videos directly inside that folder. FolderData's string id works as it is.
     *
     * `$tags` keeps only the videos that have every one of them; the server cleans each
     * tag the way it saves them, so 'Product Demo' finds 'product-demo'. Up to 20 tags.
     *
     * `$customFields` keeps only the videos whose custom fields hold these values, by field
     * key. Every field must match. A list of values is for a field that takes several;
     * true and false are for a yes or no field.
     * `$customFieldsMissing` keeps only the videos with no value for every one of these keys.
     * `$notMatchingFields` keeps only the videos with a value that does not match its field schema.
     *
     * A list that gets shorter between pages is read again, but adds and deletes
     * between the same two pages, or a reorder, can still hide or misorder an item.
     *
     * @param  list<string>  $tags
     * @param  array<string, string|int|float|bool|list<string>>  $customFields
     * @param  list<string>  $customFieldsMissing
     * @return list<VideoData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     * @throws ListPagingException When a page has no items before the last page, or the list keeps changing (retryable).
     */
    public function list(
        int|string|false|null $folderId = false,
        array $tags = [],
        array $customFields = [],
        array $customFieldsMissing = [],
        bool $notMatchingFields = false,
    ): array {
        return $this->sendForAllPages(
            fn (): ListVideosRequest => new ListVideosRequest($folderId, $tags, $customFields, $customFieldsMissing, $notMatchingFields));
    }

    /**
     * Every tag on at least one of your videos, sorted by name, in the cleaned form
     * Lakeview saves: lowercase words joined by hyphens.
     *
     * @return list<TagData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function tags(): array
    {
        return $this->sendFor(new ListTagsRequest);
    }

    /**
     * Pass `$include` (e.g. `['renditions', 'assets']`) to load related records.
     * Without it the server leaves them out, so `renditionIds` and `renditions`
     * come back empty. That keeps a status poll cheap.
     *
     * @param  array<string>  $include
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function get(string $videoId, array $include = []): VideoData
    {
        return $this->sendFor(new GetVideoRequest($videoId, $include));
    }

    /**
     * Returns every rendition in one response; this endpoint has no pages.
     *
     * @return list<RenditionData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function renditions(string $videoId): array
    {
        return $this->sendFor(new ListVideoRenditionsRequest($videoId));
    }

    /**
     * Creates an empty Video. It has no Source yet, so it stays pending until one is uploaded.
     * `custom_fields` holds values by field key and must fit the field schema: `field_schema_id`,
     * or your Team's default schema without it. Send `custom_fields` whenever you send `field_schema_id`.
     *
     * @param  array{title: string, description?: ?string, tags?: list<string>, orientation?: ?string, field_schema_id?: int|string, custom_fields?: array<string, mixed>}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function create(array $attributes): VideoData
    {
        return $this->sendFor(new CreateVideoRequest($attributes));
    }

    /**
     * `custom_fields`, when sent, replaces every custom field value the Video has.
     *
     * @param  array{title: string, tags: list<string>, description?: ?string, orientation?: ?string, field_schema_id?: int|string, custom_fields?: array<string, mixed>}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function update(string $videoId, array $attributes): VideoData
    {
        return $this->sendFor(new UpdateVideoRequest($videoId, $attributes));
    }

    /**
     * Puts the video in folder `$folderId`. Null takes it out of any folder.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function moveToFolder(string $videoId, int|string|null $folderId): VideoData
    {
        return $this->sendFor(new MoveVideoToFolderRequest($videoId, ['folder_id' => $folderId]));
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $videoId): void
    {
        $this->sendForNoContent(new DeleteVideoRequest($videoId));
    }

    /**
     * Only the active links. A listed link has no `url`: it is shown once, when created.
     *
     * @return list<WatchLinkData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function watchLinks(string $videoId): array
    {
        return $this->sendFor(new ListWatchLinksRequest($videoId));
    }

    /**
     * Lets anyone with the link watch this video without signing in. `expiry` is one
     * of `1h`, `24h`, `7d`, `30d` or `none`. Only this response carries the link's
     * `url`. Store it now: it can't be read again.
     *
     * @param  array{expiry: string, label?: ?string, viewer_watermark?: ?string}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function createWatchLink(string $videoId, array $attributes): WatchLinkData
    {
        return $this->sendFor(new CreateWatchLinkRequest($videoId, $attributes));
    }

    /**
     * The link stops working at once. Revoking twice is harmless.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function revokeWatchLink(string $watchLinkId): void
    {
        $this->sendForNoContent(new DeleteWatchLinkRequest($watchLinkId));
    }

    /**
     * Synchronous: the returned Video already has `archivedAt` and `archivedReason` set.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function archive(string $videoId): VideoData
    {
        return $this->sendFor(new ArchiveVideoRequest($videoId));
    }

    /**
     * Processes the Video again from the start. The work runs in the background:
     * wait for the returned Operation with `operations()->wait()`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function reprocess(string $videoId): OperationData
    {
        return $this->sendFor(new ReprocessVideoRequest($videoId));
    }

    /**
     * Reruns only the processing stages that failed. The work runs in the background:
     * wait for the returned Operation with `operations()->wait()`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function retryFailed(string $videoId): OperationData
    {
        return $this->sendFor(new RetryFailedVideoRequest($videoId));
    }

    /**
     * Swaps in a new file for the Video. Upload the file's parts to an Upload Session first
     * (see `uploads()`), then name that session here with the ETag of every part, in part order.
     * The work runs in the background: wait for the returned Operation with `operations()->wait()`.
     *
     * @param  list<array{part_number: int, etag: string}>  $parts
     * @param  array<string, mixed>  $sourceMetadata  What you already know about the new file, e.g. `duration_seconds`. Leaving it out clears the Video's old values until Lakeview reads the file. It follows the rules given on {@see UploadsResource::start()}.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function replaceSource(string $videoId, string $uploadSessionId, array $parts, array $sourceMetadata = []): OperationData
    {
        return $this->sendFor(new ReplaceVideoSourceRequest($videoId, $uploadSessionId, $parts, $sourceMetadata));
    }

    /**
     * The Playback Token lasts 20 minutes; fetch playback again when it expires.
     * `$viewerRef` is your own id for the viewer.
     * Lakeview stores it in the token so your analytics can match plays to viewers,
     * and drops a value that is not 1 to 200 printable ASCII characters other than `"` and `\`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function playback(string $videoId, ?string $viewerRef = null): PlaybackData
    {
        return $this->sendFor(new GetVideoPlaybackRequest($videoId, $viewerRef));
    }

    /**
     * Translates the captions of the primary audio track, or of `$audioTrackId` when given.
     * A language that already has a caption comes back `skipped`; pass `$retranslate` to
     * translate it again. A caption a human edited comes back `requires_confirmation`;
     * pass `$force` as well to overwrite it.
     *
     * @param  list<string>  $targetLanguages  BCP-47 language tags, e.g. `['fr', 'pt-BR']`.
     * @return list<CaptionTranslationData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function requestCaptionTranslations(
        string $videoId,
        array $targetLanguages,
        ?string $audioTrackId = null,
        bool $retranslate = false,
        bool $force = false,
    ): array {
        return $this->sendFor(new RequestCaptionTranslationRequest($videoId, [
            'target_languages' => $targetLanguages,
            'audio_track_id' => $audioTrackId,
            'retranslate' => $retranslate,
            'force' => $force,
        ]));
    }
}
