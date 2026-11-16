<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use SensitiveParameter;

/**
 * Only the response that creates the link carries its `$url`, because the server
 * keeps just a hash of it. Store it then: on a listed link `$url` is null.
 */
final readonly class WatchLinkData
{
    use SerializesToArray;

    /**
     * @param  string  $status  `active`, `expired` or `revoked`.
     * @param  ?string  $expiresAt  Null for a link that lasts until it is revoked.
     */
    public function __construct(
        public string $id,
        public ?string $label,
        public ?string $viewerWatermark,
        public string $status,
        public ?string $expiresAt,
        public ?string $lastAccessedAt,
        public ?string $createdAt,
        #[SensitiveParameter] public ?string $url,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) $data['id'],
            label: isset($attrs['label']) ? (string) $attrs['label'] : null,
            viewerWatermark: isset($attrs['viewer_watermark']) ? (string) $attrs['viewer_watermark'] : null,
            status: (string) ($attrs['status'] ?? ''),
            expiresAt: isset($attrs['expires_at']) ? (string) $attrs['expires_at'] : null,
            lastAccessedAt: isset($attrs['last_accessed_at']) ? (string) $attrs['last_accessed_at'] : null,
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
            url: isset($attrs['url']) ? (string) $attrs['url'] : null,
        );
    }
}
