<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Renditions;

use Lakeview\Sdk\Data\RenditionData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch a single Rendition by its ID: `GET /api/v1/renditions/{rendition}`.
 *
 * Maps to operationId `v1.renditions.show`. The JSON:API single-resource
 * envelope is projected into a flat {@see RenditionData}.
 */
class ShowRenditionRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $renditionId) {}

    public function resolveEndpoint(): string
    {
        return "/renditions/{$this->renditionId}";
    }

    /**
     * Project the JSON:API single-resource envelope into a flat {@see RenditionData}.
     */
    public function createDtoFromResponse(Response $response): RenditionData
    {
        return RenditionData::fromJsonApi((array) $response->json('data'));
    }
}
