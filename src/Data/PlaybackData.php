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
     * @param  list<CaptionData>  $captions  One per language.
     * @param  list<PlaybackAudioTrackData>  $audioTracks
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
        public string $token,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            playable: $attrs->bool('playable'),
            playlistUrl: $attrs->nullableString('playlist_url'),
            storyboardUrl: $attrs->nullableString('storyboard_url'),
            chaptersUrl: $attrs->nullableString('chapters_url'),
            chaptersJsonUrl: $attrs->nullableString('chapters_json_url'),
            captions: array_map(CaptionData::fromArray(...), array_values($attrs->array('captions'))),
            audioTracks: array_map(PlaybackAudioTrackData::fromArray(...), array_values($attrs->array('audio_tracks'))),
            token: $attrs->string('token'),
        );
    }
}
