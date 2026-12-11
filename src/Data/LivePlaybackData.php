<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Attach a player only when `playable` is true. A realtime stream takes a limited number
 * of people watching at once: by default 200 on the stream, or 300 across the live box
 * that serves it. A viewer past that limit still gets `playable` true. Their `whepUrl` is
 * null, and `masterUrl` is the stream's normal-latency HLS, about 15 seconds behind. Fetch
 * playback again before `masterUrl` expires: once a place frees, the viewer gets low
 * latency. `full` is true only when that normal-latency HLS is not available either. A
 * viewer who leaves frees their place within about a minute, so after `full` ask again
 * after a minute. `full` is always false for a `normal` stream. `overflow` is true only
 * for that viewer past the limit, not for one who got the normal-latency HLS because
 * playback was asked for with `$hlsCopy`.
 *
 * For a realtime stream, play `whepUrl` (WebRTC) first and fall back to `masterUrl`, which
 * is low-latency HLS unless `whepUrl` is null. A standard-latency stream has no `whepUrl`.
 * `transcript` is set only for a meeting-bridged stream while it is live.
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
        public bool $overflow = false,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            playable: $attrs->bool('playable'),
            full: $attrs->bool('full'),
            masterUrl: $attrs->nullableString('master_url'),
            whepUrl: $attrs->nullableString('whep_url'),
            transcript: $attrs->nullableInto('transcript', LiveTranscriptData::fromArray(...)),
            overflow: $attrs->bool('overflow'),
        );
    }
}
