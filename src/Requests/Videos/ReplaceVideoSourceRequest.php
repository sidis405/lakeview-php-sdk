<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * `parts` must be in part order.
 *
 * @implements ProducesDto<OperationData>
 */
final class ReplaceVideoSourceRequest extends Request implements HasBody, ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    /**
     * @param  list<array{part_number: int, etag: string}>  $parts
     * @param  array<string, mixed>  $sourceMetadata
     */
    public function __construct(
        private readonly string $videoId,
        private readonly string $uploadSessionId,
        private readonly array $parts,
        private readonly array $sourceMetadata = [],
    ) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/replace-source";
    }

    public function createDtoFromResponse(Response $response): OperationData
    {
        return $this->oneFrom($response, fn (array $data, array $included, array $meta): OperationData => OperationData::fromJsonApi($data, documentMeta: $meta));
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        $body = [
            'upload_session_id' => $this->uploadSessionId,
            'parts' => $this->parts,
        ];

        if ($this->sourceMetadata !== []) {
            $body['source_metadata'] = $this->sourceMetadata;
        }

        return $body;
    }
}
