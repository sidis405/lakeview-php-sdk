<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\ImportData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Imports\CreateImportRequest;
use Lakeview\Sdk\Requests\Imports\GetImportRequest;
use Saloon\Http\BaseResource;

class ImportsResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * `$url` must be http or https. Poll the returned Import with {@see get()} until its
     * status is `succeeded`, `failed` or `cancelled`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function createFromUrl(string $url): ImportData
    {
        return $this->sendFor(new CreateImportRequest($url), ImportData::class);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $importId): ImportData
    {
        return $this->sendFor(new GetImportRequest($importId), ImportData::class);
    }
}
