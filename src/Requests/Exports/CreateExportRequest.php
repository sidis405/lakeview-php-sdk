<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Exports;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\OperationData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * The Idempotency-Key lets a retried POST deduplicate within the server's 24h
 * replay window instead of starting a second export. Empty `tiers` is left out
 * of the body so the server's all-tiers default applies.
 */
final class CreateExportRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /** @param  list<string>  $tiers */
    public function __construct(private readonly array $tiers = []) {}

    public function resolveEndpoint(): string
    {
        return '/exports';
    }

    public function createDtoFromResponse(Response $response): OperationData
    {
        return OperationData::fromJsonApi(
            data: (array) $response->json('data'),
            documentMeta: (array) $response->json('meta', []),
        );
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        if ($this->tiers === []) {
            return [];
        }

        return ['tiers' => $this->tiers];
    }
}
