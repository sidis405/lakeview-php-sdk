<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\UploadPlan;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * `presigned_urls` covers only the parts still missing, and `completed_parts` holds
 * the ETags of the parts already uploaded.
 *
 * @implements ProducesDto<UploadPlan>
 */
final class ResumeUploadSessionRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    public function __construct(private readonly string $uploadSessionId) {}

    public function resolveEndpoint(): string
    {
        return "/uploads/{$this->encodePathParameter($this->uploadSessionId)}/resume";
    }

    public function createDtoFromResponse(Response $response): UploadPlan
    {
        return $this->oneFrom($response, fn (array $data, array $included, array $meta): UploadPlan => UploadPlan::fromResponse($data, $meta));
    }
}
