<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use SensitiveParameter;

/**
 * An HLS link of a playlist or a 24/7 channel: an `.m3u8` address outside players (lounge
 * screens, TV apps, VLC) play the whole list from, with no clock. Unlike a Watch Link, every
 * read carries its `$url`, because Lakeview keeps the link's secret.
 */
final readonly class HlsLinkData
{
    use SerializesToArray;

    /**
     * @param  string  $status  `active`, `expired` or `revoked`.
     * @param  ?string  $expiresAt  Null for a link that lasts until it is revoked.
     * @param  int  $plays  The Plays counted through the link: one for each Video a screen starts, at most once a day for each screen.
     * @param  ?string  $lastPlayedAt  When a screen last started a Video through the link; null until one has.
     */
    public function __construct(
        public string $id,
        public string $screeningId,
        public ?string $label,
        #[SensitiveParameter] public string $url,
        public string $status,
        public ?string $expiresAt,
        public ?string $lastAccessedAt,
        public int $plays,
        public ?string $lastPlayedAt,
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
            screeningId: $attrs->string('screening_id'),
            label: $attrs->nullableString('label'),
            url: $attrs->string('url'),
            status: $attrs->string('status'),
            expiresAt: $attrs->nullableString('expires_at'),
            lastAccessedAt: $attrs->nullableString('last_accessed_at'),
            plays: $attrs->int('plays'),
            lastPlayedAt: $attrs->nullableString('last_played_at'),
            createdAt: $attrs->string('created_at'),
            teamId: $attrs->int('team_id'),
            createdBy: $attrs->nullableInto('created_by', CreatedByData::fromArray(...)),
        );
    }
}
