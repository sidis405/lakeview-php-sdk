<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use Saloon\Http\Response;

trait HydratesDataList
{
    /**
     * List endpoints carry their items under `data`, unpaginated.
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
