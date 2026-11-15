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
        /** @var array<string, mixed> $attrs */
        $attrs = $item['attributes'] ?? [];

        return new self(
            id: (string) $item['id'],
            kind: (string) ($attrs['kind'] ?? ''),
            resolutionLabel: isset($attrs['resolution_label']) ? (string) $attrs['resolution_label'] : null,
            bitrate: isset($attrs['bitrate']) ? (int) $attrs['bitrate'] : null,
            status: (string) ($attrs['status'] ?? ''),
        );
    }
}
