<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Attach a player only when `playable` is true. When it is false, `full` says whether a
 * realtime stream has taken its 200 new viewers for this clock hour; it is always false
 * for a standard-latency stream. For a realtime stream, play `whepUrl`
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
        public bool $full,
        public ?string $masterUrl,
        public ?string $whepUrl,
        public ?LiveTranscriptData $transcript,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        $transcript = $attrs->nullableArray('transcript');

        return new self(
            id: $attrs->id(),
            playable: $attrs->bool('playable'),
            full: $attrs->bool('full'),
            masterUrl: $attrs->nullableString('master_url'),
            whepUrl: $attrs->nullableString('whep_url'),
            transcript: $transcript !== null ? LiveTranscriptData::fromArray($transcript) : null,
        );
    }
}
