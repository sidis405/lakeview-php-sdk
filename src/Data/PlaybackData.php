<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Check `playable` before building a player: the URLs are null while it is false.
 * The URLs are on Lakeview's viewing address, not the app's address.
 * `token` is the Playback Token the player sends when fetching playlists. It lasts 20 minutes; fetch playback again when it expires.
 */
final readonly class PlaybackData
{
    use SerializesToArray;

    /**
     * @param  array<int, mixed>  $captions
     * @param  array<int, mixed>  $audioTracks
     */
    public function __construct(
        public string $id,
        public bool $playable,
        public ?string $playlistUrl,
        public ?string $storyboardUrl,
        public ?string $chaptersUrl,
        public ?string $chaptersJsonUrl,
        public array $captions,
        public array $audioTracks,
        public ?string $token,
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
