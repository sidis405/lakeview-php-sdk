<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use Saloon\Http\Response;

/**
 * A request that knows what its response turns into, so whoever sends it gets
 * that type back without naming it again.
 *
 * @template-covariant T
 */
interface ProducesDto
{
    /** @return T */
    public function createDtoFromResponse(Response $response): mixed;
}
