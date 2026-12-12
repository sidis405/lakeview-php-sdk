<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\ListsVideos;
use Lakeview\Sdk\Concerns\ManagesCaptionsAndChapters;
use Lakeview\Sdk\Concerns\ManagesPublicLink;
use Lakeview\Sdk\Concerns\ManagesTranscripts;
use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\PlaybackData;
use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Data\TagData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Data\WatchLinkData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\Tags\DeleteTagRequest;
use Lakeview\Sdk\Requests\Tags\ListTagsRequest;
use Lakeview\Sdk\Requests\Tags\UpdateTagRequest;
use Lakeview\Sdk\Requests\Videos\ArchiveVideoRequest;
use Lakeview\Sdk\Requests\Videos\CreateVideoRequest;
use Lakeview\Sdk\Requests\Videos\CreateWatchLinkRequest;
use Lakeview\Sdk\Requests\Videos\DeleteVideoRequest;
use Lakeview\Sdk\Requests\Videos\DeleteWatchLinkRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoPlaybackRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoRequest;
use Lakeview\Sdk\Requests\Videos\ListVideoRenditionsRequest;
use Lakeview\Sdk\Requests\Videos\ListWatchLinksRequest;
use Lakeview\Sdk\Requests\Videos\MoveVideoToFolderRequest;
use Lakeview\Sdk\Requests\Videos\PreviewReprocessVideoRequest;
use Lakeview\Sdk\Requests\Videos\PreviewRetryFailedVideoRequest;
use Lakeview\Sdk\Requests\Videos\ReplaceVideoSourceRequest;
use Lakeview\Sdk\Requests\Videos\ReprocessVideoRequest;
use Lakeview\Sdk\Requests\Videos\RetryFailedVideoRequest;
use Lakeview\Sdk\Requests\Videos\UpdateVideoRequest;
use Saloon\Http\BaseResource;

class VideosResource extends BaseResource
{
    use ListsVideos;
    use ManagesCaptionsAndChapters;
    use ManagesPublicLink;
    use ManagesTranscripts;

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
     * Renames the Tag across all Videos that use it. Lakeview returns the cleaned name.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends.
     */
    public function renameTag(string $tagId, string $name): TagData
    {
        return $this->sendFor(new UpdateTagRequest($tagId, ['name' => $name]));
    }

    /**
     * Deletes the Tag and removes it from every Video that uses it.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function deleteTag(string $tagId): void
    {
        $this->sendForNoContent(new DeleteTagRequest($tagId));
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
     * What `reprocess()` would cost, without starting anything. `verdict` says whether
     * the run may start.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function previewReprocess(string $videoId): CostEnvelopeData
    {
        return $this->sendFor(new PreviewReprocessVideoRequest($videoId));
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
     * What `retryFailed()` would cost, without starting anything. `verdict` says whether
     * the run may start.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function previewRetryFailed(string $videoId): CostEnvelopeData
    {
        return $this->sendFor(new PreviewRetryFailedVideoRequest($videoId));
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
}
