<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use Lakeview\Sdk\Data\WireAttributes;
use Lakeview\Sdk\Exceptions\ListPagingException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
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
     * one list. Each request brings its own filters; only `page` is added here. A page
     * without `meta.last_page` throws, and the pages read before it are not returned:
     * stopping there could drop the pages after it. A page with no items before the
     * last page throws too: a wrong, large `last_page` would otherwise be walked to its end through empty pages.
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
            $pageItems = $request->createDtoFromResponse($response);
            $meta = new WireAttributes((array) $response->json('meta'));
            $lastPage = MissingFieldException::whileReading($response, fn (): int => $meta->int('last_page'));

            if ($pageItems === [] && $page < $lastPage) {
                throw new ListPagingException($response, "Page {$page} of {$lastPage} came back with no items, so the rest of the list cannot be read. The list may have shrunk while it was read; reading it again may succeed.", retryable: true);
            }

            $items = [...$items, ...$pageItems];
        } while ($page < $lastPage);

        return $items;
    }

    /**
     * Asks again with each `meta.next_cursor` until the server sends none, and
     * returns every item as one list. Each request brings its own filters; only
     * `cursor` is added here. A page without the `meta.next_cursor` key throws: only
     * a null there says no page follows. An empty cursor, or one already followed,
     * throws too: following it would ask for the same pages without end.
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
        $followed = [];

        do {
            $request = $newRequest();

            if ($cursor !== null) {
                $request->query()->add('cursor', $cursor);
            }

            $response = $this->connector->send($request)->throw();
            $items = [...$items, ...$request->createDtoFromResponse($response)];
            $meta = new WireAttributes((array) $response->json('meta'));
            $cursor = MissingFieldException::whileReading($response, fn (): ?string => $meta->sentNullableString('next_cursor'));

            if ($cursor === '') {
                throw new ListPagingException($response, 'The server sent an empty `meta.next_cursor`, so the rest of the list cannot be read.', retryable: false);
            }

            if ($cursor !== null && isset($followed[$cursor])) {
                throw new ListPagingException($response, "The server sent the `meta.next_cursor` `{$cursor}` a second time, so reading on would never end.", retryable: false);
            }

            if ($cursor !== null) {
                $followed[$cursor] = true;
            }
        } while ($cursor !== null);

        return $items;
    }
}
