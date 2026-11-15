<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class CaptionTranslationData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $language,
        public string $status,
        public ?string $detail,
    ) {}

    /** @param  array<string, mixed>  $data */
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
