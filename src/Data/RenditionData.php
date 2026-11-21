<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class RenditionData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $kind,
        public ?string $resolutionLabel,
        public ?int $bitrate,
        public string $status,
    ) {}

    /** @param  array<string, mixed>  $item */
    public static function fromJsonApi(array $item): self
    {
        $attrs = new WireAttributes((array) ($item['attributes'] ?? []));

        return new self(
            id: (string) $item['id'],
            kind: $attrs->string('kind'),
            resolutionLabel: $attrs->nullableString('resolution_label'),
            bitrate: $attrs->nullableInt('bitrate'),
            status: $attrs->string('status'),
        );
    }
}
