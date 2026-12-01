<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use Lakeview\Sdk\Data\WireAttributes;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Http\ProducesDto;
use Saloon\Http\Request;
use Saloon\Http\Response;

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
     * one list. Each request brings its own filters; only `page` is added here. A page
     * without `meta.last_page` throws: stopping there could drop the pages after it.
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
            $lastPage = $this->lastPage($response);
        } while ($page < $lastPage);

        return $items;
    }

    /**
     * Asks again with each `meta.next_cursor` until the server sends none, and
     * returns every item as one list. Each request brings its own filters; only
     * `cursor` is added here. A page without the `meta.next_cursor` key throws: only
     * a null there says no page follows.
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
            $cursor = $this->nextCursor($response);
        } while ($cursor !== null);

        return $items;
    }

    /** @throws MissingFieldException */
    private function lastPage(Response $response): int
    {
        $meta = new WireAttributes((array) $response->json('meta'));

        return MissingFieldException::whileReading($response, fn (): int => $meta->int('last_page'));
    }

    /** @throws MissingFieldException */
    private function nextCursor(Response $response): ?string
    {
        $meta = new WireAttributes((array) $response->json('meta'));

        return MissingFieldException::whileReading($response, fn (): ?string => $meta->sentNullableString('next_cursor'));
    }
}
