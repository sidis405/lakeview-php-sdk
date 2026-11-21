<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Tags;

use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The server does not paginate this list.
 */
final class ListTagsRequest extends Request
{
    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/tags';
    }

    /** @return list<string> */
    public function createDtoFromResponse(Response $response): array
    {
        /** @var array<array{attributes?: array{name?: string}}> $tags */
        $tags = (array) $response->json('data', []);

        return array_map(fn (array $tag): string => (string) ($tag['attributes']['name'] ?? ''), array_values($tags));
    }
}
