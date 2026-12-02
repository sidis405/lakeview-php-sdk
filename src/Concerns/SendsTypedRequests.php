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
     * How many times in all a page-numbered list is read from page 1, first read included,
     * before the SDK gives up on one that keeps getting shorter.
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
     * later item onto a page already read, where it is never seen. So when `meta.total`
     * drops below the highest total seen in this read, the list is read again from
     * page 1, up to PAGED_LIST_READS reads in all, and then throws a retryable
     * ListPagingException.
     *
     * A list that grows is not read again, because busy lists such as delivery
     * attempts grow all the time. An added item only pushes an item already read onto
     * the next page. That item is kept once, where and as it was last read. A list
     * that grows past twice page 1's `last_page` while it is read throws a retryable
     * ListPagingException.
     *
     * Two changes go unseen. Items added and deleted between the same two pages can
     * leave the total level or higher. A reorder between pages (a renamed Folder)
     * leaves it level. Either can hide an item or put one out of the server's order.
     *
     * @template T of object{id: string}
     *
     * @param  Closure(): (Request&ProducesDto<list<T>>)  $newRequest
     * @return list<T>
     */
    private function sendForAllPages(Closure $newRequest): array
    {
        for ($read = 1; ; $read++) {
            $items = $this->readPagesOnce($newRequest, lastRead: $read === self::PAGED_LIST_READS);

            if ($items !== null) {
                return $items;
            }
        }
    }

    /**
     * One walk from page 1 for sendForAllPages(). Null when `meta.total` dropped, so
     * the walk must start over; on the last read that throws instead.
     *
     * @template T of object{id: string}
     *
     * @param  Closure(): (Request&ProducesDto<list<T>>)  $newRequest
     * @return ?list<T>
     */
    private function readPagesOnce(Closure $newRequest, bool $lastRead): ?array
    {
        $items = [];
        $page = 0;
        $highestTotal = null;
        $firstLastPage = null;

        do {
            $page++;
            $request = $newRequest();
            $request->query()->add('page', $page);

            $response = $this->connector->send($request)->throw();
            $pageItems = $request->createDtoFromResponse($response);
            $meta = new WireAttributes((array) $response->json('meta'));
            $lastPage = MissingFieldException::whileReading($response, fn (): int => $meta->int('last_page'));
            $total = MissingFieldException::whileReading($response, fn (): int => $meta->int('total'));
            $firstLastPage ??= $lastPage;

            if ($highestTotal !== null && $total < $highestTotal) {
                if ($lastRead) {
                    throw new ListPagingException($response, 'The list kept getting shorter while its pages were read, so it cannot be read whole. Ask for it again later.', retryable: true);
                }

                return null;
            }

            $highestTotal = $total;

            if ($pageItems === [] && $page < $lastPage) {
                throw new ListPagingException($response, "Page {$page} of {$lastPage} came back with no items, so the rest of the list cannot be read.");
            }

            foreach ($pageItems as $item) {
                unset($items[$item->id]);
                $items[$item->id] = $item;
            }

            if ($page < $lastPage && $page >= 2 * $firstLastPage) {
                throw new ListPagingException($response, 'The list kept growing while its pages were read, so it cannot be read whole. Ask for it again later.', retryable: true);
            }
        } while ($page < $lastPage);

        return array_values($items);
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
