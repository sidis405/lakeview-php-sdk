<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\WebhookDeadLetterData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The server queues the stored delivery again exactly as it was first sent; it does not
 * rebuild it from current data.
 *
 * @implements ProducesDto<WebhookDeadLetterData>
 */
final class ReplayWebhookDeadLetterRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    public function __construct(private readonly string $deadLetterId) {}

    public function resolveEndpoint(): string
    {
        return "/account/webhook/dead-letters/{$this->encodePathParameter($this->deadLetterId)}/replay";
    }

    public function createDtoFromResponse(Response $response): WebhookDeadLetterData
    {
        return $this->oneFrom($response, WebhookDeadLetterData::fromJsonApi(...));
    }
}
