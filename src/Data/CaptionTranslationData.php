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
        $attrs = new WireAttributes((array) ($data['attributes'] ?? []));

        return new self(
            id: (string) ($data['id'] ?? ''),
            language: $attrs->string('language'),
            status: $attrs->string('status'),
            detail: $attrs->nullableString('detail'),
        );
    }
}
