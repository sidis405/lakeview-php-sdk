<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The ingest credential is disclosed once, on the create response, and is null
 * on every read.
 *
 * On an ended stream with no `$videoId` yet, `$recordingPending` tells "the
 * recording is on its way" apart from "no VOD is coming".
 */
class LiveStreamData
{
    use SerializesToArray;

    /**
     * @param  array{status: string, status_label: string, failure_reason: string, platform: string}|null  $bridge  Null for an encoder stream.
     * @param  array<string>  $availableActions
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $status,
        public readonly ?string $feederKind,
        public readonly ?string $videoId,
        public readonly ?string $watchUrl,
        public readonly ?string $videoUrl,
        public readonly ?bool $dvrMode,
        public readonly ?bool $recordingPending,
        public readonly ?string $latencyTier,
        public readonly ?bool $feedConnected,
        public readonly ?string $scheduledStartAt,
        public readonly ?string $feedLastSeenAt,
        public readonly ?string $reservedAt,
        public readonly ?string $feedConnectedAt,
        public readonly ?string $wentLiveAt,
        public readonly ?string $endedAt,
        public readonly ?string $archivedAt,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
        public readonly ?array $bridge,
        public readonly ?string $ingestServerUrl,
        public readonly ?string $ingestStreamKey,
        public readonly array $availableActions,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        /** @var array<string, mixed> $meta */
        $meta = $data['meta'] ?? [];

        $bridge = null;
        if (is_array($attrs['bridge'] ?? null)) {
            $bridge = [
                'status' => (string) ($attrs['bridge']['status'] ?? ''),
                'status_label' => (string) ($attrs['bridge']['status_label'] ?? ''),
                'failure_reason' => (string) ($attrs['bridge']['failure_reason'] ?? ''),
                'platform' => (string) ($attrs['bridge']['platform'] ?? ''),
            ];
        }

        /** @var array<string, mixed> $ingest */
        $ingest = is_array($attrs['ingest'] ?? null) ? $attrs['ingest'] : [];

        return new self(
            id: (string) ($data['id'] ?? ''),
            title: (string) ($attrs['title'] ?? ''),
            status: (string) ($attrs['status'] ?? ''),
            feederKind: isset($attrs['feeder_kind']) ? (string) $attrs['feeder_kind'] : null,
            videoId: isset($attrs['video_id']) ? (string) $attrs['video_id'] : null,
            watchUrl: isset($attrs['watch_url']) ? (string) $attrs['watch_url'] : null,
            videoUrl: isset($attrs['video_url']) ? (string) $attrs['video_url'] : null,
            dvrMode: isset($attrs['dvr_mode']) ? (bool) $attrs['dvr_mode'] : null,
            recordingPending: isset($attrs['recording_pending']) ? (bool) $attrs['recording_pending'] : null,
            latencyTier: isset($attrs['latency_tier']) ? (string) $attrs['latency_tier'] : null,
            feedConnected: isset($attrs['feed_connected']) ? (bool) $attrs['feed_connected'] : null,
            scheduledStartAt: isset($attrs['scheduled_start_at']) ? (string) $attrs['scheduled_start_at'] : null,
            feedLastSeenAt: isset($attrs['feed_last_seen_at']) ? (string) $attrs['feed_last_seen_at'] : null,
            reservedAt: isset($attrs['reserved_at']) ? (string) $attrs['reserved_at'] : null,
            feedConnectedAt: isset($attrs['feed_connected_at']) ? (string) $attrs['feed_connected_at'] : null,
            wentLiveAt: isset($attrs['went_live_at']) ? (string) $attrs['went_live_at'] : null,
            endedAt: isset($attrs['ended_at']) ? (string) $attrs['ended_at'] : null,
            archivedAt: isset($attrs['archived_at']) ? (string) $attrs['archived_at'] : null,
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
            updatedAt: isset($attrs['updated_at']) ? (string) $attrs['updated_at'] : null,
            bridge: $bridge,
            ingestServerUrl: isset($ingest['server_url']) ? (string) $ingest['server_url'] : null,
            ingestStreamKey: isset($ingest['stream_key']) ? (string) $ingest['stream_key'] : null,
            availableActions: (array) ($meta['available_actions'] ?? []),
        );
    }
}
