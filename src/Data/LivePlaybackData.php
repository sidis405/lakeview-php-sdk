<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for a Live Playback resource.
 *
 * Projects the JSON:API `live-playback` envelope onto flat fields. `playable`
 * gates whether the player should attach; `masterUrl` is the HLS master
 * manifest and is null until the stream is actually playable. `sessionRef`
 * echoes the viewer session handle when one was supplied. All envelope
 * knowledge lives in {@see fromJsonApi()}.
 */
class LivePlaybackData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly bool $playable,
        public readonly ?string $masterUrl,
        public readonly ?string $sessionRef,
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

        return new self(
            id: (string) ($data['id'] ?? ''),
            playable: (bool) ($attrs['playable'] ?? false),
            masterUrl: isset($attrs['master_url']) ? (string) $attrs['master_url'] : null,
            sessionRef: isset($attrs['session_ref']) ? (string) $attrs['session_ref'] : null,
        );
    }
}
