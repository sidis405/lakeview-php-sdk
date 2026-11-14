<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\SearchResultData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Search\SearchRequest;
use Saloon\Http\BaseResource;

class SearchResource extends BaseResource
{
    /**
     * @param  array<string, scalar|array<int, scalar>>  $filters  Query filters such as `video_id`, `folder_id`, `language`, `date_from`, `date_to`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function query(string $query, array $filters = []): SearchResultData
    {
        /** @var SearchResultData */
        return $this->connector->send(new SearchRequest($query, $filters))->throw()->dto();
    }
}
