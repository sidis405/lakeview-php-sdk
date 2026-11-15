<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Lakeview\Sdk\Data\PaginatedCollection;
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
     * @return PaginatedCollection<T>
     */
    private function sendForCollection(Request $request, string $item): PaginatedCollection
    {
        /** @var PaginatedCollection<T> */
        return $this->sendFor($request, PaginatedCollection::class);
    }
}
