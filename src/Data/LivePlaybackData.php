<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `playable` gates whether the player should attach. For a realtime stream
 * `whepUrl` is the primary surface and `masterUrl` (LL-HLS) its fallback.
 * `whepUrl` is always null for a standard-latency stream. `transcript` is set
 * only for a bridged stream while it is live.
 */
class LivePlaybackData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $id,
        public readonly bool $playable,
        public readonly ?string $masterUrl,
        public readonly ?string $whepUrl,
        public readonly ?string $sessionRef,
        public readonly ?LiveTranscriptData $transcript = null,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        /** @var array<string, mixed>|null $transcript */
        $transcript = is_array($attrs['transcript'] ?? null)
            ? $attrs['transcript']
            : null;

        return new self(
            id: (string) ($data['id'] ?? ''),
            playable: (bool) ($attrs['playable'] ?? false),
            masterUrl: isset($attrs['master_url']) ? (string) $attrs['master_url'] : null,
            whepUrl: isset($attrs['whep_url']) ? (string) $attrs['whep_url'] : null,
            sessionRef: isset($attrs['session_ref']) ? (string) $attrs['session_ref'] : null,
            transcript: $transcript !== null ? LiveTranscriptData::fromArray($transcript) : null,
        );
    }
}
