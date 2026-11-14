<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Check `playable` before building a player; the URLs are null until then.
 * `token` is a short-lived credential the player presents to the playlist origin.
 */
class PlaybackData
{
    use SerializesToArray;

    /**
     * @param  array<int, mixed>  $captions
     * @param  array<int, mixed>  $audioTracks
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

    /** @param  array<string, mixed>  $data */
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
