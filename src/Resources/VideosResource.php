<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Requests\Videos\GetVideoRequest;
use Lakeview\Sdk\Requests\Videos\ListVideoRenditionsRequest;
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
}
