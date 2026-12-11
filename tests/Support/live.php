<?php

declare(strict_types=1);

function liveStreamResource(array $attributeOverrides = [], array $overrides = []): array
{
    return array_merge([
        'id' => 'ls-1',
        'type' => 'live-streams',
        'attributes' => array_merge([
            'title' => 'Launch keynote',
            'status' => 'live',
            'feeder_kind' => 'encoder',
            'team_id' => 42,
            'created_by' => ['type' => 'api_key', 'id' => 7],
            'custom_fields' => CUSTOM_FIELDS,
            'field_schema_id' => 12,
            'not_matching_fields' => [],
            'video_id' => null,
            'watch_url' => 'https://watch.test/ls-1',
            'video_url' => null,
            'dvr_mode' => true,
            'latency_tier' => 'normal',
            'feed_connected' => true,
            'viewers' => 42,
            'recording_pending' => false,
            'bridge' => null,
            'restream_destinations' => [],
            'scheduled_start_at' => null,
            'planned_minutes' => null,
            'feed_last_seen_at' => '2025-01-15T10:01:00Z',
            'reserved_at' => '2025-01-15T09:59:00Z',
            'feed_connected_at' => '2025-01-15T10:00:30Z',
            'went_live_at' => '2025-01-15T10:01:00Z',
            'ended_at' => null,
            'archived_at' => null,
            'created_at' => '2025-01-15T09:59:00Z',
            'updated_at' => '2025-01-15T10:01:00Z',
        ], $attributeOverrides),
    ], $overrides);
}

function liveStreamEnvelope(array $attributeOverrides = []): array
{
    return ['data' => liveStreamResource($attributeOverrides)];
}

/** Live playback for a meeting-bridged realtime stream that is live and has room. */
function livePlaybackEnvelope(array $attributeOverrides = []): array
{
    return [
        'data' => [
            'id' => 'ls-1',
            'type' => 'live-playback',
            'attributes' => array_merge([
                'playable' => true,
                'full' => false,
                'overflow' => false,
                'master_url' => 'https://play.test/live-token/hls/master.m3u8',
                'whep_url' => 'https://relay.test/ls-1/whep?token=view',
                'transcript' => [
                    'channel' => 'live.ls-1.transcript',
                    'event' => 'transcript.utterance',
                    'connection' => [
                        'key' => 'reverb-public-key',
                        'host' => 'reverb.example.test',
                        'port' => 443,
                        'scheme' => 'https',
                    ],
                ],
            ], $attributeOverrides),
        ],
    ];
}

/** Live playback that cannot be played: not live yet, ended, or a realtime stream that is full. */
function unplayableLivePlaybackEnvelope(bool $full = false): array
{
    return livePlaybackEnvelope(['playable' => false, 'full' => $full, 'master_url' => null, 'whep_url' => null, 'transcript' => null]);
}
