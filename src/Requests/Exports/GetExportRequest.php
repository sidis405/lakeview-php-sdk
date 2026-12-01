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
        return $this->oneFrom($response, static fn (array $data, array $included, array $meta): ExportPoll => new ExportPoll(
            export: OperationData::fromJsonApi($data, documentMeta: $meta),
            manifest: new WireAttributes($meta)->nullableInto('manifest', ExportManifestData::fromArray(...)),
        ));
    }
}
