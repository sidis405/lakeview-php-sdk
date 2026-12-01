<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Search;

use Lakeview\Sdk\Data\SearchResultData;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<SearchResultData> */
final class SearchRequest extends Request implements ProducesDto
{
    #[Override]
    protected Method $method = Method::GET;

    /** @param  array<string, scalar|array<int, scalar>>  $filters */
    public function __construct(
        private readonly string $term,
        private readonly array $filters = [],
    ) {}

    public function resolveEndpoint(): string
    {
        return '/search';
    }

    public function createDtoFromResponse(Response $response): SearchResultData
    {
        return MissingFieldException::whileReading($response, fn (): SearchResultData => SearchResultData::fromResponse((array) $response->json()));
    }

    /** @return array<string, mixed> */
    protected function defaultQuery(): array
    {
        return array_merge(['q' => $this->term], $this->filters);
    }
}
