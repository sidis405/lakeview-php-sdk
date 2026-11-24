<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use Lakeview\Sdk\Http\ProducesDto;
use Saloon\Http\Request;

trait SendsTypedRequests
{
    /**
     * @template T
     *
     * @param  Request&ProducesDto<T>  $request
     * @return T
     */
    private function sendFor(Request&ProducesDto $request): mixed
    {
        return $request->createDtoFromResponse($this->connector->send($request)->throw());
    }

    private function sendForNoContent(Request $request): void
    {
        $this->connector->send($request)->throw();
    }

    /**
     * Asks for page 1, 2 and on up to `meta.last_page`, and returns every item as
     * one list. Each request brings its own filters; only `page` is added here.
     *
     * @template T
     *
     * @param  Closure(): (Request&ProducesDto<list<T>>)  $newRequest
     * @return list<T>
     */
    private function sendForAllPages(Closure $newRequest): array
    {
        $items = [];
        $page = 0;

        do {
            $page++;
            $request = $newRequest();
            $request->query()->add('page', $page);

            $response = $this->connector->send($request)->throw();
            $items = [...$items, ...$request->createDtoFromResponse($response)];
            $lastPage = (int) $response->json('meta.last_page', 1);
        } while ($page < $lastPage);

        return $items;
    }

    /**
     * Asks again with each `meta.next_cursor` until the server sends none, and
     * returns every item as one list. Each request brings its own filters; only
     * `cursor` is added here.
     *
     * @template T
     *
     * @param  Closure(): (Request&ProducesDto<list<T>>)  $newRequest
     * @return list<T>
     */
    private function sendForAllCursorPages(Closure $newRequest): array
    {
        $items = [];
        $cursor = null;

        do {
            $request = $newRequest();

            if ($cursor !== null) {
                $request->query()->add('cursor', $cursor);
            }

            $response = $this->connector->send($request)->throw();
            $items = [...$items, ...$request->createDtoFromResponse($response)];
            $cursor = $response->json('meta.next_cursor');
        } while ($cursor !== null);

        return $items;
    }
}
