<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Exports;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\OperationData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The poll loop uses this instead of GetOperationRequest because only this
 * endpoint carries `meta.manifest`, re-signed on every poll once the export
 * succeeds.
 */
final class GetExportRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $exportId) {}

    public function resolveEndpoint(): string
    {
        return "/exports/{$this->encodePathParameter($this->exportId)}";
    }

    public function createDtoFromResponse(Response $response): OperationData
    {
        $data = (array) $response->json('data');

        // /exports/{id} sends attributes.error as a plain string, while
        // /operations/{id} sends {class, reason}. Wrap it so errorReason is set.
        if (is_string($data['attributes']['error'] ?? null)) {
            $data['attributes']['error'] = ['reason' => $data['attributes']['error']];
        }

        return OperationData::fromJsonApi(
            data: $data,
            documentMeta: (array) $response->json('meta', []),
        );
    }
}
