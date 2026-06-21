<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Search;

use Lakeview\Sdk\Data\SearchResultData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Search transcripts across a tenant's Videos: `GET /api/v1/search`.
 *
 * Maps to operationId `v1.search`. The query term `q` is required; the optional
 * filters (for example `video_id`, `folder_id`, `language`, the date range, and
 * the dedup/cap relaxation flags) are passed through verbatim as query
 * parameters. The plain JSON envelope is projected into a {@see SearchResultData}.
 */
class SearchRequest extends Request
{
    protected Method $method = Method::GET;

    /**
     * @param  array<string, scalar|array<int, scalar>>  $filters  Optional query filters merged alongside `q`.
     */
    public function __construct(
        private readonly string $term,
        private readonly array $filters = [],
    ) {}

    public function resolveEndpoint(): string
    {
        return '/search';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        return array_merge(['q' => $this->term], $this->filters);
    }

    /**
     * Project the search response envelope into a flat {@see SearchResultData}.
     */
    public function createDtoFromResponse(Response $response): SearchResultData
    {
        return SearchResultData::fromResponse((array) $response->json());
    }
}
