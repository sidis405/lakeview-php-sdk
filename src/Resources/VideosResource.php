<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\CaptionTranslationData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\PaginatedCollection;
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
use Lakeview\Sdk\Requests\Videos\ReplaceVideoSourceRequest;
use Lakeview\Sdk\Requests\Videos\ReprocessVideoRequest;
use Lakeview\Sdk\Requests\Videos\RequestCaptionTranslationRequest;
use Lakeview\Sdk\Requests\Videos\RetryFailedVideoRequest;
use Lakeview\Sdk\Requests\Videos\UpdateVideoRequest;
use Saloon\Http\BaseResource;

class VideosResource extends BaseResource
{
    /**
     * Without `$include` (e.g. `['renditions', 'assets']`) the server omits
     * relationships, so `renditionIds` and `renditions` are empty. That keeps a status poll cheap.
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

        /** @var VideoData */
        return $this->connector->send($request)->throw()->dto();
    }

    /**
     * Always a single complete page: the server does not paginate.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function renditions(string $videoId): PaginatedCollection
    {
        /** @var PaginatedCollection<RenditionData> */
        return $this->connector->send(new ListVideoRenditionsRequest($videoId))->throw()->dto();
    }

    /**
     * The Video has no Source yet and starts Pending.
     *
     * @param  array{title: string, description?: ?string, tags?: list<string>, orientation?: ?string}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function create(array $attributes): VideoData
    {
        /** @var VideoData */
        return $this->connector->send(new CreateVideoRequest($attributes))->throw()->dto();
    }

    /**
     * @param  array{title: string, tags: list<string>, description?: ?string, orientation?: ?string}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function update(string $videoId, array $attributes): VideoData
    {
        /** @var VideoData */
        return $this->connector->send(new UpdateVideoRequest($videoId, $attributes))->throw()->dto();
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
        /** @var VideoData */
        return $this->connector->send(new ArchiveVideoRequest($videoId))->throw()->dto();
    }

    /**
     * Reprocesses from scratch. Async: poll the returned Operation.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function reprocess(string $videoId): OperationData
    {
        /** @var OperationData */
        return $this->connector->send(new ReprocessVideoRequest($videoId))->throw()->dto();
    }

    /**
     * Retries only the failed stages. Async: poll the returned Operation.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function retryFailed(string $videoId): OperationData
    {
        /** @var OperationData */
        return $this->connector->send(new RetryFailedVideoRequest($videoId))->throw()->dto();
    }

    /**
     * Async: poll the returned Operation.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function replaceSource(string $videoId): OperationData
    {
        /** @var OperationData */
        return $this->connector->send(new ReplaceVideoSourceRequest($videoId))->throw()->dto();
    }

    /**
     * The signed token is short-lived. `$viewerRef` scopes it to a viewer for analytics attribution.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function playback(string $videoId, ?string $viewerRef = null): PlaybackData
    {
        $request = new GetVideoPlaybackRequest($videoId);

        if ($viewerRef !== null) {
            $request->query()->add('viewer_ref', $viewerRef);
        }

        /** @var PlaybackData */
        return $this->connector->send($request)->throw()->dto();
    }

    /**
     * Uses the primary audio track unless `$audioTrackId` names another. A language
     * with a caption is `skipped` unless `$retranslate`, and retranslating a
     * human-edited caption `requires_confirmation` unless `$force` is also set.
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
