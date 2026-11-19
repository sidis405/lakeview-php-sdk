<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\CaptionTranslationData;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

final class RequestCaptionTranslationRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{target_languages: list<string>, audio_track_id?: ?string, retranslate?: bool, force?: bool, dry_run?: bool}  $payload */
    public function __construct(
        private readonly string $videoId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/caption-translations";
    }

    /** @return array<CaptionTranslationData> */
    public function createDtoFromResponse(Response $response): array
    {
        return array_map(
            CaptionTranslationData::fromJsonApi(...),
            (array) $response->json('data', []),
        );
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return $this->payload;
    }
}
