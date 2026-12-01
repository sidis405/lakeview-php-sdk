<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\FieldSchemaData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\FieldSchemas\ListFieldSchemasRequest;
use Saloon\Http\BaseResource;

class FieldSchemasResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * Every field schema of your Team. Pass a schema's id as `field_schema_id` when you
     * create a Video or a Live Stream; without one the default schema applies.
     *
     * @return list<FieldSchemaData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function list(): array
    {
        return $this->sendFor(new ListFieldSchemasRequest);
    }
}
