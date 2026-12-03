<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\TranscriptExportData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<TranscriptExportData> */
final class ExportVideoTranscriptRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HydratesData;

    #[Override]
    protected Method $method = Method::GET;

    /** @param 'txt'|'srt'|'vtt'|'json' $format */
    public function __construct(private readonly string $videoId, private readonly string $format) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/transcript/export";
    }

    public function createDtoFromResponse(Response $response): TranscriptExportData
    {
        return $this->oneFrom($response, TranscriptExportData::fromJsonApi(...));
    }

    /** @return array{format: string} */
    protected function defaultQuery(): array
    {
        return ['format' => $this->format];
    }
}
