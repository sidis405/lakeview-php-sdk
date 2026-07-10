<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Flat DTO for a Video's playback handle.
 *
 * Projects the JSON:API `playback` resource (`data.attributes.*`) onto flat,
 * typed fields. Consumers read `$playback->playlistUrl` and `$playback->token`,
 * never the raw envelope. All JSON:API knowledge lives in {@see fromJsonApi()}.
 *
 * `playlistUrl` and the side-channel URLs are null until the Video is playable;
 * `playable` is the authoritative gate the caller checks before building a
 * player. `token` is the short-lived signed credential the player presents to
 * the playlist origin.
 */
class PlaybackData
{
    use SerializesToArray;

    /**
     * @param  array<int, mixed>  $captions  Caption tracks from data.attributes.captions; shape varies, read by key.
     * @param  array<int, mixed>  $audioTracks  Audio tracks from data.attributes.audio_tracks; shape varies, read by key.
     */
    public function __construct(
        public readonly string $id,
        public readonly bool $playable,
        public readonly ?string $playlistUrl,
        public readonly ?string $storyboardUrl,
        public readonly ?string $chaptersUrl,
        public readonly ?string $chaptersJsonUrl,
        public readonly array $captions,
        public readonly array $audioTracks,
        public readonly ?string $token,
    ) {}

    /**
     * Flatten a JSON:API `playback` single-resource object into a flat DTO.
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
            playlistUrl: isset($attrs['playlist_url']) ? (string) $attrs['playlist_url'] : null,
            storyboardUrl: isset($attrs['storyboard_url']) ? (string) $attrs['storyboard_url'] : null,
            chaptersUrl: isset($attrs['chapters_url']) ? (string) $attrs['chapters_url'] : null,
            chaptersJsonUrl: isset($attrs['chapters_json_url']) ? (string) $attrs['chapters_json_url'] : null,
            captions: (array) ($attrs['captions'] ?? []),
            audioTracks: (array) ($attrs['audio_tracks'] ?? []),
            token: isset($attrs['token']) ? (string) $attrs['token'] : null,
        );
    }
}
