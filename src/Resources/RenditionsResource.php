<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Renditions\ShowRenditionRequest;
use Saloon\Http\BaseResource;

/**
 * The Renditions resource grouping.
 *
 * Reached via `Lakeview::renditions()`. A Rendition is one generated HLS
 * resolution tier for a Video.
 */
class RenditionsResource extends BaseResource
{
    /**
     * Fetch a single Rendition by its ID.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $renditionId): RenditionData
    {
        /** @var RenditionData */
        return $this->connector->send(new ShowRenditionRequest($renditionId))->throw()->dto();
    }
}
