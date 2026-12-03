<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Saloon\Http\Response;

/**
 * Turns a write into its dry run with a `Prefer: dry-run` header (RFC 7240). The server
 * then estimates the cost and changes nothing. The reply has no `data`, only `meta`, with
 * the cost under `meta.cost`.
 *
 * @internal
 */
trait PreviewsCost
{
    public function createDtoFromResponse(Response $response): CostEnvelopeData
    {
        return MissingFieldException::whileReading($response, fn (): CostEnvelopeData => CostEnvelopeData::fromArray((array) $response->json('meta.cost', [])));
    }

    /** @return array<string, string> */
    protected function defaultHeaders(): array
    {
        return ['Prefer' => 'dry-run'];
    }
}
