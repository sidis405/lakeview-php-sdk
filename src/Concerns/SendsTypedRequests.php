<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use Lakeview\Sdk\Data\WireAttributes;
use Lakeview\Sdk\Exceptions\ListPagingException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Http\ProducesDto;
use Saloon\Http\Request;
use Saloon\Http\Response;

trait SendsTypedRequests
{
    /**
     * The number of times a paged list is read from page 1 when its `meta.total`
     * changes between pages, before the SDK gives up on a list that keeps changing.
     */
    private const int PAGED_LIST_READS = 3;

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
     * without `meta.last_page` or `meta.total` throws, and the pages read before it are
     * not returned: stopping there could drop the pages after it. A page with no items
     * before the last page throws too: a wrong, large `last_page` would otherwise be
     * walked to its end through empty pages.
     *
     * Pages are counted by position, so an item deleted between two requests moves a
     * later item onto a page already read, and an added one repeats an item. When
     * `meta.total` changes from one page to the next the list is read again from page
     * 1. A change that keeps the total (one item added and one deleted between the same
     * two pages) cannot be seen this way, so the list can still miss or repeat an item.
     *
     * @template T
     *
     * @param  Closure(): (Request&ProducesDto<list<T>>)  $newRequest
     * @return list<T>
     */
    private function sendForAllPages(Closure $newRequest): array
    {
        for ($read = 1; ; $read++) {
            [$items, $changedAt] = $this->readAllPages($newRequest);

            if (! $changedAt instanceof Response) {
                return $items;
            }

            if ($read === self::PAGED_LIST_READS) {
                throw new ListPagingException($changedAt, 'The list kept changing while its pages were read, so it cannot be read whole. Ask for it again later.');
            }
        }
    }

    /**
     * One walk from page 1 to `meta.last_page`. It stops at the first page whose
     * `meta.total` differs from page 1's and returns that page's response with no items.
     *
     * @template T
     *
     * @param  Closure(): (Request&ProducesDto<list<T>>)  $newRequest
     * @return array{list<T>, ?Response}
     */
    private function readAllPages(Closure $newRequest): array
    {
        $items = [];
        $page = 0;
        $firstTotal = null;

        do {
            $page++;
            $request = $newRequest();
            $request->query()->add('page', $page);

            $response = $this->connector->send($request)->throw();
            $pageItems = $request->createDtoFromResponse($response);
            $meta = new WireAttributes((array) $response->json('meta'));
            $lastPage = MissingFieldException::whileReading($response, fn (): int => $meta->int('last_page'));
            $total = MissingFieldException::whileReading($response, fn (): int => $meta->int('total'));
            $firstTotal ??= $total;

            if ($total !== $firstTotal) {
                return [[], $response];
            }

            if ($pageItems === [] && $page < $lastPage) {
                throw new ListPagingException($response, "Page {$page} of {$lastPage} came back with no items, so the rest of the list cannot be read.");
            }

            $items = [...$items, ...$pageItems];
        } while ($page < $lastPage);

        return [$items, null];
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
                throw new ListPagingException($response, 'The server sent an empty `meta.next_cursor`, so the rest of the list cannot be read.');
            }

            if ($cursor !== null) {
                if (isset($followed[$cursor])) {
                    throw new ListPagingException($response, 'The server sent a `meta.next_cursor` it had already sent, so reading on would never end.');
                }

                $followed[$cursor] = true;
            }
        } while ($cursor !== null);

        return $items;
    }
}
