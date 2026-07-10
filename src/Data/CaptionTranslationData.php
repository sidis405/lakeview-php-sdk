<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Flat DTO for an accepted caption-translation request.
 */
class CaptionTranslationData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $id,
        public readonly string $language,
        public readonly string $status,
        public readonly ?string $detail,
    ) {}

    /**
     * Flatten a JSON:API caption-translation resource object into a flat DTO.
     *
     * @param  array<string, mixed>  $data  A single JSON:API resource object.
     */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) ($data['id'] ?? ''),
            language: (string) ($attrs['language'] ?? ''),
            status: (string) ($attrs['status'] ?? ''),
            detail: isset($attrs['detail']) ? (string) $attrs['detail'] : null,
        );
    }
}
