<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Exports;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Export\ExportPollResult;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Poll a library export Operation: `GET /api/v1/exports/{id}`.
 *
 * Maps to operationId `v1.exports.show`. Unlike `GET /operations/{id}`, this
 * endpoint carries `meta.manifest` alongside the Operation snapshot — the
 * manifest is populated (and re-signed) on every poll once the Operation
 * succeeds. The resource's poll loop uses this request rather than the generic
 * {@see GetOperationRequest} so that the manifest is never discarded before the
 * downloader can use it.
 */
class GetExportRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $exportId) {}

    public function resolveEndpoint(): string
    {
        return "/exports/{$this->encodePathParameter($this->exportId)}";
    }

    /**
     * Project the response into an {@see ExportPollResult} holding both the
     * Operation snapshot and the manifest (null while running, populated on success).
     */
    public function createDtoFromResponse(Response $response): ExportPollResult
    {
        $data = (array) $response->json('data');

        // /exports/{id} types attributes.error as string|null (plain reason string),
        // while /operations/{id} sends {class, reason}. Normalise to the object
        // shape before handing off to OperationData::fromJsonApi so errorReason
        // is always populated on a failed export.
        if (is_string($data['attributes']['error'] ?? null)) {
            $data['attributes']['error'] = ['reason' => $data['attributes']['error']];
        }

        $operation = OperationData::fromJsonApi(
            data: $data,
            documentMeta: (array) $response->json('meta', []),
        );

        $rawManifest = $response->json('meta.manifest');

        $manifest = is_array($rawManifest) ? ExportManifestData::fromArray($rawManifest) : null;

        return new ExportPollResult(
            operation: $operation,
            manifest: $manifest,
        );
    }
}
