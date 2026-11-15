<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\WebhookDeadLetterData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The server re-enqueues the frozen envelope as it was, not a rebuilt one.
 */
final class ReplayWebhookDeadLetterRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $deadLetterId) {}

    public function resolveEndpoint(): string
    {
        return "/account/webhook/dead-letters/{$this->encodePathParameter($this->deadLetterId)}/replay";
    }

    public function createDtoFromResponse(Response $response): WebhookDeadLetterData
    {
        return WebhookDeadLetterData::fromJsonApi((array) $response->json('data'));
    }
}
