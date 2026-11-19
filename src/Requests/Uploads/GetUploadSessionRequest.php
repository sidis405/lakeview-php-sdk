<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\UploadSessionData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class GetUploadSessionRequest extends Request
{
    use EncodesPathParameters;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $uploadSessionId) {}

    public function resolveEndpoint(): string
    {
        return "/uploads/{$this->encodePathParameter($this->uploadSessionId)}";
    }

    public function createDtoFromResponse(Response $response): UploadSessionData
    {
        return UploadSessionData::fromJsonApi((array) $response->json('data'));
    }
}
