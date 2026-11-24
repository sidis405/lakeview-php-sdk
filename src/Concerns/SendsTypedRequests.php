<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use Saloon\Http\Request;
use Saloon\Http\Response;

trait SendsTypedRequests
{
    /**
     * @template T of object
     *
     * @param  class-string<T>  $dto
     * @return T
     */
    private function sendFor(Request $request, string $dto): object
    {
        return $this->dtoFrom($this->connector->send($request)->throw(), $dto);
    }

    private function sendForNoContent(Request $request): void
    {
        $this->connector->send($request)->throw();
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $dto
     * @return T
     */
    private function dtoFrom(Response $response, string $dto): object
    {
        /** @var T */
        return $response->dto();
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $item
     * @return list<T>
     */
    private function sendForList(Request $request, string $item): array
    {
        return $this->dtoListFrom($this->connector->send($request)->throw(), $item);
    }

    /**
     * Asks for page 1, 2 and on up to `meta.last_page`, and returns every item as
     * one list. Each request brings its own filters; only `page` is added here.
     *
     * @template T of object
     *
     * @param  Closure(): Request  $newRequest
     * @param  class-string<T>  $item
     * @return list<T>
     */
    private function sendForAllPages(Closure $newRequest, string $item): array
    {
        $items = [];
        $page = 0;

        do {
            $page++;
            $request = $newRequest();
            $request->query()->add('page', $page);

            $response = $this->connector->send($request)->throw();
            $items = [...$items, ...$this->dtoListFrom($response, $item)];
            $lastPage = (int) $response->json('meta.last_page', 1);
        } while ($page < $lastPage);

        return $items;
    }

    /**
     * Asks again with each `meta.next_cursor` until the server sends none, and
     * returns every item as one list. Each request brings its own filters; only
     * `cursor` is added here.
     *
     * @template T of object
     *
     * @param  Closure(): Request  $newRequest
     * @param  class-string<T>  $item
     * @return list<T>
     */
    private function sendForAllCursorPages(Closure $newRequest, string $item): array
    {
        $items = [];
        $cursor = null;

        do {
            $request = $newRequest();

            if ($cursor !== null) {
                $request->query()->add('cursor', $cursor);
            }

            $response = $this->connector->send($request)->throw();
            $items = [...$items, ...$this->dtoListFrom($response, $item)];
            $cursor = $response->json('meta.next_cursor');
        } while ($cursor !== null);

        return $items;
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $item
     * @return list<T>
     */
    private function dtoListFrom(Response $response, string $item): array
    {
        /** @var list<T> */
        return $response->dto();
    }
}
