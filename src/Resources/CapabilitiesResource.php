<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\CapabilityData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Saloon\Http\BaseResource;

class CapabilitiesResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * Every action the token's abilities and the Team's Plan allow, with the meters
     * each counts against. A resource's available actions say which of them its
     * current state lets run.
     *
     * @return list<CapabilityData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function list(): array
    {
        return $this->sendFor(new GetCapabilitiesRequest);
    }
}
