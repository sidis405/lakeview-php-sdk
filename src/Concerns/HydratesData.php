<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Saloon\Http\Response;

/**
 * @internal
 */
trait HydratesData
{
    /**
     * Hydrates the one resource under `data`. The item gets the document's `data`,
     * `included` and `meta`, in that order. A DTO that takes only `data` can be
     * passed as `X::fromJsonApi(...)`, because PHP drops the extra arguments. Pass
     * a closure when the DTO takes a later part under another name, or must not
     * see one.
     *
     * @template T of object
     *
     * @param  Closure(array<string, mixed>, array<int, array<string, mixed>>, array<string, mixed>): T  $item
     * @return T
     */
    private function oneFrom(Response $response, Closure $item): object
    {
        return MissingFieldException::whileReading($response, fn (): object => $item(
            (array) $response->json('data'),
            (array) $response->json('included', []),
            (array) $response->json('meta', []),
        ));
    }
}
