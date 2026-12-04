<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use SensitiveParameter;

/**
 * A Video's Public Link: the one watch link that never expires and names no viewer.
 * Unlike other links, every response carries its `$url`, so it can be read again.
 */
final readonly class PublicLinkData
{
    use SerializesToArray;

    /**
     * @param  ?string  $lastAccessedAt  Null until someone starts playback through the link.
     */
    public function __construct(
        public string $id,
        #[SensitiveParameter] public string $url,
        public ?string $lastAccessedAt,
        public string $createdAt,
        public int $teamId,
        public ?CreatedByData $createdBy,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            url: $attrs->string('url'),
            lastAccessedAt: $attrs->nullableString('last_accessed_at'),
            createdAt: $attrs->string('created_at'),
            teamId: $attrs->int('team_id'),
            createdBy: $attrs->nullableInto('created_by', CreatedByData::fromArray(...)),
        );
    }
}
