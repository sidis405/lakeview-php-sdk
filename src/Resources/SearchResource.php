<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\SearchResultData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Search\SearchRequest;
use Saloon\Http\BaseResource;

/**
 * The Search resource grouping.
 *
 * Reached via `Lakeview::search()`. Searches transcripts across a tenant's
 * Videos and projects the response into a flat {@see SearchResultData}.
 */
class SearchResource extends BaseResource
{
    /**
     * Search transcripts for `$query`. Pass optional filters (for example
     * `video_id`, `folder_id`, `language`, `date_from`, `date_to`) as query
     * parameters merged alongside the term.
     *
     * @param  array<string, scalar|array<int, scalar>>  $filters  Optional query filters.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function query(string $query, array $filters = []): SearchResultData
    {
        /** @var SearchResultData */
        return $this->connector->send(new SearchRequest($query, $filters))->throw()->dto();
    }
}
