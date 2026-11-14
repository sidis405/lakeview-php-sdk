<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Renditions\ShowRenditionRequest;
use Saloon\Http\BaseResource;

class RenditionsResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $renditionId): RenditionData
    {
        return $this->sendFor(new ShowRenditionRequest($renditionId), RenditionData::class);
    }
}
