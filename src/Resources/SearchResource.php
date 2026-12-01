<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\SearchResultData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\Search\SearchRequest;
use Saloon\Http\BaseResource;

class SearchResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * @param  array<string, scalar|array<int, scalar>>  $filters  Query filters such as `video_id`, `folder_id`, `language`, `date_from`, `date_to`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function query(string $query, array $filters = []): SearchResultData
    {
        return $this->sendFor(new SearchRequest($query, $filters));
    }
}
