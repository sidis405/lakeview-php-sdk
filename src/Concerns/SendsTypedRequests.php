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
     * one list. A filter set to false is left out. A null filter is sent as the
     * string 'null', which the server reads as "none", e.g. no parent or folder.
     * A list is sent as one filter with several values.
     *
     * @template T of object
     *
     * @param  Closure(): Request  $newRequest
     * @param  array<string, int|string|list<string>|false|null>  $filters
     * @param  class-string<T>  $item
     * @return list<T>
     */
    private function sendForAllPages(Closure $newRequest, array $filters, string $item): array
    {
        $items = [];
        $page = 0;

        do {
            $page++;
            $request = $newRequest();

            foreach ($filters as $name => $value) {
                if ($value !== false) {
                    $request->query()->add($name, match (true) {
                        $value === null => 'null',
                        is_array($value) => $value,
                        default => (string) $value,
                    });
                }
            }

            $request->query()->add('page', $page);

            $response = $this->connector->send($request)->throw();
            $items = [...$items, ...$this->dtoListFrom($response, $item)];
            $lastPage = (int) $response->json('meta.last_page', 1);
        } while ($page < $lastPage);

        return $items;
    }

    /**
     * Asks again with each `meta.next_cursor` until the server sends none, and
     * returns every item as one list. The filter rule differs from
     * sendForAllPages(): here a null filter is left out, because no filter on a
     * cursor list takes "none" as a value.
     *
     * @template T of object
     *
     * @param  Closure(): Request  $newRequest
     * @param  array<string, string|null>  $filters
     * @param  class-string<T>  $item
     * @return list<T>
     */
    private function sendForAllCursorPages(Closure $newRequest, array $filters, string $item): array
    {
        $query = array_filter($filters, static fn (?string $value): bool => $value !== null);
        $items = [];
        $cursor = null;

        do {
            $request = $newRequest();
            $request->query()->merge($cursor === null ? $query : [...$query, 'cursor' => $cursor]);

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
