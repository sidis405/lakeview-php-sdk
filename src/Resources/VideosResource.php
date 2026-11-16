<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\CaptionTranslationData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\PlaybackData;
use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Videos\ArchiveVideoRequest;
use Lakeview\Sdk\Requests\Videos\CreateVideoRequest;
use Lakeview\Sdk\Requests\Videos\DeleteVideoRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoPlaybackRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoRequest;
use Lakeview\Sdk\Requests\Videos\ListVideoRenditionsRequest;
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
     * Pass `$include` (e.g. `['renditions', 'assets']`) to load related records.
     * Without it the server leaves them out, so `renditionIds` and `renditions`
     * come back empty. That keeps a status poll cheap.
     *
     * @param  array<string>  $include
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $videoId, array $include = []): VideoData
    {
        $request = new GetVideoRequest($videoId);

        if ($include !== []) {
            $request->query()->add('include', implode(',', $include));
        }

        return $this->sendFor($request, VideoData::class);
    }

    /**
     * Returns every rendition in one response; this endpoint has no pages.
     *
     * @return list<RenditionData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function renditions(string $videoId): array
    {
        return $this->sendForList(new ListVideoRenditionsRequest($videoId), RenditionData::class);
    }

    /**
     * Creates an empty Video. It has no Source yet, so it stays pending until one is uploaded.
     *
     * @param  array{title: string, description?: ?string, tags?: list<string>, orientation?: ?string}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function create(array $attributes): VideoData
    {
        return $this->sendFor(new CreateVideoRequest($attributes), VideoData::class);
    }

    /**
     * @param  array{title: string, tags: list<string>, description?: ?string, orientation?: ?string}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function update(string $videoId, array $attributes): VideoData
    {
        return $this->sendFor(new UpdateVideoRequest($videoId, $attributes), VideoData::class);
    }

    /**
     * Puts the video in folder `$folderId`. Null takes it out of any folder.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function moveToFolder(string $videoId, ?int $folderId): VideoData
    {
        return $this->sendFor(new MoveVideoToFolderRequest($videoId, ['folder_id' => $folderId]), VideoData::class);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $videoId): void
    {
        $this->connector->send(new DeleteVideoRequest($videoId))->throw();
    }

    /**
     * Synchronous: the returned Video already has `archivedAt` and `archivedReason` set.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function archive(string $videoId): VideoData
    {
        return $this->sendFor(new ArchiveVideoRequest($videoId), VideoData::class);
    }

    /**
     * Processes the Video again from the start. The work runs in the background:
     * wait for the returned Operation with `operations()->wait()`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function reprocess(string $videoId): OperationData
    {
        return $this->sendFor(new ReprocessVideoRequest($videoId), OperationData::class);
    }

    /**
     * Reruns only the processing stages that failed. The work runs in the background:
     * wait for the returned Operation with `operations()->wait()`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function retryFailed(string $videoId): OperationData
    {
        return $this->sendFor(new RetryFailedVideoRequest($videoId), OperationData::class);
    }

    /**
     * The work runs in the background: wait for the returned Operation with `operations()->wait()`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function replaceSource(string $videoId): OperationData
    {
        return $this->sendFor(new ReplaceVideoSourceRequest($videoId), OperationData::class);
    }

    /**
     * The signed token is short-lived. `$viewerRef` is your own id for the viewer.
     * Lakeview stores it in the token so your analytics can match plays to viewers,
     * and drops a malformed or over-long value.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function playback(string $videoId, ?string $viewerRef = null): PlaybackData
    {
        $request = new GetVideoPlaybackRequest($videoId);

        if ($viewerRef !== null) {
            $request->query()->add('viewer_ref', $viewerRef);
        }

        return $this->sendFor($request, PlaybackData::class);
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
     */
    public function requestCaptionTranslations(
        string $videoId,
        array $targetLanguages,
        ?string $audioTrackId = null,
        bool $retranslate = false,
        bool $force = false,
    ): array {
        /** @var list<CaptionTranslationData> */
        return $this->connector->send(new RequestCaptionTranslationRequest($videoId, [
            'target_languages' => $targetLanguages,
            'audio_track_id' => $audioTrackId,
            'retranslate' => $retranslate,
            'force' => $force,
        ]))->throw()->dto();
    }
}
