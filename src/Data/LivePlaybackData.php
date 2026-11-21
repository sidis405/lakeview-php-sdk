<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Attach a player only when `playable` is true. For a realtime stream, play `whepUrl`
 * (WebRTC) first and fall back to `masterUrl` (low-latency HLS). A standard-latency stream
 * has no `whepUrl`. `transcript` is set only for a meeting-bridged stream while it is live.
 *
 * `masterUrl` is on Lakeview's viewing address and carries a Playback Token in its path.
 * It expires after 20 minutes; fetch playback again for a fresh one.
 */
final readonly class LivePlaybackData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public bool $playable,
        public ?string $masterUrl,
        public ?string $whepUrl,
        public ?string $sessionRef,
        public ?LiveTranscriptData $transcript = null,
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
