<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\CaptionTranslationData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Request caption translations for a Video:
 * `POST /api/v1/videos/{video}/caption-translations`.
 *
 * Maps to operationId `v1.videos.captionTranslations.store`.
 */
class RequestCaptionTranslationRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array{target_languages: list<string>, audio_track_id?: ?string, retranslate?: bool, force?: bool, dry_run?: bool}  $payload  The translation body.
     */
    public function __construct(
        private readonly string $videoId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/caption-translations";
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->payload;
    }

    /**
     * @return list<CaptionTranslationData>
     */
    public function createDtoFromResponse(Response $response): array
    {
        return array_map(
            static fn (array $item): CaptionTranslationData => CaptionTranslationData::fromJsonApi($item),
            (array) $response->json('data', []),
        );
    }
}
