<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for a Rendition: one generated HLS resolution tier for a Video.
 *
 * Hydrated from a JSON:API `renditions` resource object — attributes are
 * extracted from `attributes.*` and the envelope is discarded. Consumers read
 * `$rendition->kind`, never the raw JSON shape.
 */
class RenditionData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $kind,
        public readonly ?string $resolutionLabel,
        public readonly ?int $bitrate,
        public readonly string $status,
    ) {}

    /**
     * Flatten a JSON:API rendition resource object into a flat DTO.
     *
     * @param  array<string, mixed>  $item  A single JSON:API resource object.
     */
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
