<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use Saloon\Http\Response;

/**
 * @internal
 */
trait HydratesDataList
{
    /**
     * Hydrates every item under `data`. Most list endpoints send the whole list in one
     * response. A paged list is hydrated one page at a time.
     *
     * @template T of object
     *
     * @param  Closure(array<string, mixed>): T  $item
     * @return list<T>
     */
    private function listFrom(Response $response, Closure $item): array
    {
        return array_map($item, array_values((array) $response->json('data', [])));
    }
}
