<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\ImportData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Imports\CreateImportRequest;
use Lakeview\Sdk\Requests\Imports\GetImportRequest;
use Saloon\Http\BaseResource;

class ImportsResource extends BaseResource
{
    /**
     * `$url` must be http or https. Poll the returned Import with {@see get()} until it is terminal.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function createFromUrl(string $url): ImportData
    {
        /** @var ImportData */
        return $this->connector->send(new CreateImportRequest($url))->throw()->dto();
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $importId): ImportData
    {
        /** @var ImportData */
        return $this->connector->send(new GetImportRequest($importId))->throw()->dto();
    }
}
