<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Exports;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\WireAttributes;
use Lakeview\Sdk\Export\ExportPoll;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The export wait loop polls this instead of GetOperationRequest, because only this
 * endpoint returns `meta.manifest`. Once the export succeeds, each poll returns the
 * manifest with freshly signed URLs.
 *
 * @implements ProducesDto<ExportPoll>
 */
final class GetExportRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HydratesData;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $exportId) {}

    public function resolveEndpoint(): string
    {
        return "/exports/{$this->encodePathParameter($this->exportId)}";
    }

    public function createDtoFromResponse(Response $response): ExportPoll
    {
        return $this->oneFrom($response, static function (array $data, array $included, array $meta): ExportPoll {
            // /exports/{id} sends attributes.error as a plain string, while
            // /operations/{id} sends {class, reason}. Wrap it so errorReason is set.
            if (is_string($data['attributes']['error'] ?? null)) {
                $data['attributes']['error'] = ['reason' => $data['attributes']['error']];
            }

            return new ExportPoll(
                export: OperationData::fromJsonApi($data, documentMeta: $meta),
                manifest: new WireAttributes($meta)->nullableInto('manifest', ExportManifestData::fromArray(...)),
            );
        });
    }
}
