<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\PlaybackData;
use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Requests\Videos\ArchiveVideoRequest;
use Lakeview\Sdk\Requests\Videos\CreateVideoRequest;
use Lakeview\Sdk\Requests\Videos\DeleteVideoRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoPlaybackRequest;
use Lakeview\Sdk\Requests\Videos\GetVideoRequest;
use Lakeview\Sdk\Requests\Videos\ListVideoRenditionsRequest;
use Lakeview\Sdk\Requests\Videos\ReplaceVideoSourceRequest;
use Lakeview\Sdk\Requests\Videos\ReprocessVideoRequest;
use Lakeview\Sdk\Requests\Videos\RetryFailedVideoRequest;
use Lakeview\Sdk\Requests\Videos\UpdateVideoRequest;
use Saloon\Http\BaseResource;

/**
 * The Videos resource grouping.
 *
 * Reached via `Lakeview::videos()` (or `$lakeview->videos()`). Each method
 * maps a natural operation name to the underlying Request, so callers never
 * construct Request objects directly.
 */
class VideosResource extends BaseResource
{
    /**
     * Fetch a single Video by its ID.
     *
     * Returns a flat {@see VideoData} DTO. Pass relationship names in `$include`
     * (e.g. `['renditions', 'assets']`) to request a compound document: the
     * server will populate `data.relationships` and top-level `included`, which
     * the DTO surfaces as `$video->renditionIds` and `$video->renditions`.
     * Without `$include` those fields are empty/null — the default plain GET
     * omits relationships entirely, which is correct for a cheap status poll.
     *
     * Throws `\LogicException` if the server returns a 4xx or 5xx response.
     *
     * @param  array<string>  $include  Relationship names to include (maps to `?include=...`).
     */
    public function get(string $videoId, array $include = []): VideoData
    {
        $request = new GetVideoRequest($videoId);

        if ($include !== []) {
            $request->query()->add('include', implode(',', $include));
        }

        /** @var VideoData */
        return $this->connector->send($request)->dtoOrFail();
    }

    /**
     * List the Renditions for a Video.
     *
     * The `/api/v1/videos/{video}/renditions` endpoint returns the full
     * collection without server-side pagination, so the returned
     * {@see PaginatedCollection} is always a single complete page
     * (nextUrl/prevUrl will be null). The PaginatedCollection wrapper is kept
     * so later paginated endpoints reuse the same seam.
     *
     * Throws `\LogicException` if the server returns a 4xx or 5xx response.
     */
    public function renditions(string $videoId): PaginatedCollection
    {
        /** @var PaginatedCollection<RenditionData> */
        return $this->connector->send(new ListVideoRenditionsRequest($videoId))->dtoOrFail();
    }

    /**
     * Create a Video from metadata alone, before any Source is attached.
     *
     * `$attributes` carries the write body: `title` is required; `description`,
     * `tags`, and `orientation` are optional. The created Video starts Pending
     * and is returned as a flat {@see VideoData}.
     *
     * Throws `\LogicException` if the server returns a 4xx or 5xx response.
     *
     * @param  array{title: string, description?: ?string, tags?: list<string>, orientation?: ?string}  $attributes
     */
    public function create(array $attributes): VideoData
    {
        /** @var VideoData */
        return $this->connector->send(new CreateVideoRequest($attributes))->dtoOrFail();
    }

    /**
     * Update a Video's metadata.
     *
     * `$attributes` carries the write body: `title` and `tags` are required;
     * `description` and `orientation` are optional. The updated Video is
     * returned as a flat {@see VideoData}.
     *
     * Throws `\LogicException` if the server returns a 4xx or 5xx response.
     *
     * @param  array{title: string, tags: list<string>, description?: ?string, orientation?: ?string}  $attributes
     */
    public function update(string $videoId, array $attributes): VideoData
    {
        /** @var VideoData */
        return $this->connector->send(new UpdateVideoRequest($videoId, $attributes))->dtoOrFail();
    }

    /**
     * Delete a Video.
     *
     * The server returns 204 with no body, so there is no DTO. A failure
     * surfaces as a `\LogicException` via the typed-exception factory.
     */
    public function delete(string $videoId): void
    {
        $this->connector->send(new DeleteVideoRequest($videoId))->dtoOrFail();
    }

    /**
     * Archive a Video.
     *
     * Archiving is synchronous: the updated Video is returned directly as a flat
     * {@see VideoData} with `archivedAt` and `archivedReason` populated.
     *
     * Throws `\LogicException` if the server returns a 4xx or 5xx response.
     */
    public function archive(string $videoId): VideoData
    {
        /** @var VideoData */
        return $this->connector->send(new ArchiveVideoRequest($videoId))->dtoOrFail();
    }

    /**
     * Reprocess a Video's Source from scratch.
     *
     * Async: returns the initial {@see OperationData} handle to poll until the
     * Operation reaches a terminal status.
     *
     * Throws `\LogicException` if the server returns a 4xx or 5xx response.
     */
    public function reprocess(string $videoId): OperationData
    {
        /** @var OperationData */
        return $this->connector->send(new ReprocessVideoRequest($videoId))->dtoOrFail();
    }

    /**
     * Retry only the failed stages of a Video's processing.
     *
     * Async: returns the initial {@see OperationData} handle to poll until the
     * Operation reaches a terminal status.
     *
     * Throws `\LogicException` if the server returns a 4xx or 5xx response.
     */
    public function retryFailed(string $videoId): OperationData
    {
        /** @var OperationData */
        return $this->connector->send(new RetryFailedVideoRequest($videoId))->dtoOrFail();
    }

    /**
     * Replace a Video's Source and reprocess it.
     *
     * Async: returns the initial {@see OperationData} handle to poll until the
     * Operation reaches a terminal status.
     *
     * Throws `\LogicException` if the server returns a 4xx or 5xx response.
     */
    public function replaceSource(string $videoId): OperationData
    {
        /** @var OperationData */
        return $this->connector->send(new ReplaceVideoSourceRequest($videoId))->dtoOrFail();
    }

    /**
     * Fetch a Video's playback handle (playlist URL, side-channel URLs, caption
     * tracks, and a short-lived signed token).
     *
     * Pass `$viewerRef` to scope the issued token to a viewer for analytics
     * attribution (maps to `?viewer_ref=...`).
     *
     * Throws `\LogicException` if the server returns a 4xx or 5xx response.
     */
    public function playback(string $videoId, ?string $viewerRef = null): PlaybackData
    {
        $request = new GetVideoPlaybackRequest($videoId);

        if ($viewerRef !== null) {
            $request->query()->add('viewer_ref', $viewerRef);
        }

        /** @var PlaybackData */
        return $this->connector->send($request)->dtoOrFail();
    }
}
