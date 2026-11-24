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
        public int $teamId,
        public ?CreatedByData $createdBy,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            label: $attrs->nullableString('label'),
            viewerWatermark: $attrs->nullableString('viewer_watermark'),
            status: $attrs->string('status'),
            expiresAt: $attrs->nullableString('expires_at'),
            lastAccessedAt: $attrs->nullableString('last_accessed_at'),
            createdAt: $attrs->nullableString('created_at'),
            url: $attrs->nullableString('url'),
            teamId: $attrs->requiredInt('team_id'),
            createdBy: $attrs->nullableInto('created_by', CreatedByData::fromArray(...)),
        );
    }
}
