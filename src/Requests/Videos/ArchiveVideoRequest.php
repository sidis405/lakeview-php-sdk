<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\VideoData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class ArchiveVideoRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    #[Override]
    protected Method $method = Method::POST;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/archive";
    }

    public function createDtoFromResponse(Response $response): VideoData
    {
        return VideoData::fromJsonApi(
            data: (array) $response->json('data'),
            included: (array) $response->json('included', []),
        );
    }
}
