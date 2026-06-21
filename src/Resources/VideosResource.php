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
     * Returns a flat {@see VideoData} DTO. Pass `?include=renditions` in
     * `$query` to have included renditions hydrated into `$video->renditions`.
     *
     * @param  array<string, string>  $query  Optional query string parameters.
     */
    public function get(string $videoId, array $query = []): VideoData
    {
        $request = new GetVideoRequest($videoId);

        if ($query !== []) {
            $request->query()->merge($query);
        }

        /** @var VideoData */
        return $this->connector->send($request)->dto();
    }

    /**
     * List the Renditions for a Video.
     *
     * Returns a {@see PaginatedCollection} of flat {@see RenditionData}
     * DTOs. Pagination links are read from the top-level `links` envelope.
     */
    public function renditions(string $videoId): PaginatedCollection
    {
        /** @var PaginatedCollection */
        return $this->connector->send(new ListVideoRenditionsRequest($videoId))->dto();
    }
}
