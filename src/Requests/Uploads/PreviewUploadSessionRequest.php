<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\PreviewsCost;
use Lakeview\Sdk\Concerns\SendsPayload;
use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * The dry run of CreateUploadSessionRequest: the same `POST /uploads`, which starts nothing.
 *
 * @implements ProducesDto<CostEnvelopeData>
 */
final class PreviewUploadSessionRequest extends Request implements HasBody, ProducesDto
{
    use HasIdempotencyKey;
    use PreviewsCost;
    use SendsPayload;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{file_name: string, file_size: int, content_type: string}  $payload  The create body to price. */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/uploads';
    }
}
