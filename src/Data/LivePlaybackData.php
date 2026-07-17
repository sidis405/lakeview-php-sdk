<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Flat DTO for a Live Playback resource.
 *
 * Projects the JSON:API `live-playback` envelope onto flat fields. `playable`
 * gates whether the player should attach. `masterUrl` is the Laravel-signed
 * HLS manifest for a normal-latency stream (present while live or draining), or
 * the relay box's LL-HLS URL carrying a signed viewer token for a realtime
 * stream (present only while live). `whepUrl` is the relay box's WebRTC (WHEP)
 * URL for a live realtime stream, the primary low-latency surface with
 * `masterUrl` as its fallback; it is always null for a standard-latency stream.
 * `sessionRef` echoes the viewer session handle when one was supplied.
 * `transcript` carries the public channel coordinates for a bridged stream
 * while it is live, and is null for every other stream. All envelope knowledge
 * lives in {@see fromJsonApi()}.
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

    /**
     * Flatten a JSON:API `live-playback` single-resource document into a flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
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
