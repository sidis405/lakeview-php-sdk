<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use LogicException;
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

    /**
     * @template T of object
     *
     * @param  class-string<T>  $dto
     * @return T
     */
    private function dtoFrom(Response $response, string $dto): object
    {
        $result = $response->dto();

        if (! $result instanceof $dto) {
            throw new LogicException(sprintf('%s hydrated %s, expected %s.', $response->getRequest()::class, get_debug_type($result), $dto));
        }

        return $result;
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
     * @template T of object
     *
     * @param  class-string<T>  $item
     * @return list<T>
     */
    private function dtoListFrom(Response $response, string $item): array
    {
        $items = $response->dto();
        $request = $response->getRequest();

        if (! is_array($items) || ! array_is_list($items)) {
            throw new LogicException(sprintf('%s hydrated %s, expected a list of %s.', $request::class, get_debug_type($items), $item));
        }

        foreach ($items as $element) {
            if (! $element instanceof $item) {
                throw new LogicException(sprintf('%s hydrated a list holding %s, expected %s.', $request::class, get_debug_type($element), $item));
            }
        }

        return $items;
    }
}
