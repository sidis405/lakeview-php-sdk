<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\ImportData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Imports\CreateImportRequest;
use Lakeview\Sdk\Requests\Imports\GetImportRequest;
use Saloon\Http\BaseResource;

/**
 * The Imports resource grouping.
 *
 * Reached via `Lakeview::imports()`. An Import ingests a Video from a
 * caller-owned http or https URL and reports progress as an operation.
 */
class ImportsResource extends BaseResource
{
    /**
     * Create a Video by importing from a caller-owned URL. Returns the import
     * operation the caller polls via {@see get()} until it is terminal.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function createFromUrl(string $url): ImportData
    {
        /** @var ImportData */
        return $this->connector->send(new CreateImportRequest($url))->throw()->dto();
    }

    /**
     * Fetch a single Import by its ID.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $importId): ImportData
    {
        /** @var ImportData */
        return $this->connector->send(new GetImportRequest($importId))->throw()->dto();
    }
}
