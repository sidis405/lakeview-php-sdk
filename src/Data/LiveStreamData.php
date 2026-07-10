<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Flat DTO for a Live Stream resource.
 *
 * Projects the JSON:API `live-streams` envelope (`data.type`, `data.attributes`)
 * onto flat, typed properties. Consumers read `$stream->status`,
 * `$stream->watchUrl`, never the raw envelope. All envelope knowledge lives in
 * {@see fromJsonApi()}.
 *
 * This DTO also carries the credential and bridge projections so a single type
 * covers every live-stream response shape:
 * - `$ingestServerUrl` / `$ingestStreamKey` come from `attributes.ingest` and
 *   are disclosed once, on the reserve (store) response. They are null on every
 *   read.
 * - `$bridge` is the bot lifecycle sub-object for a meeting-bridge feeder; it is
 *   null for an encoder stream.
 * - `$recordingPending` is true while an ended relay stream's provider
 *   recording is still being polled for, fetched, or transcoded into the VOD.
 *   It distinguishes "the recording is on its way" from "no VOD is coming" on
 *   an ended stream whose `$videoId` is still null, and goes false at every
 *   terminal state.
 */
class LiveStreamData
{
    use SerializesToArray;

    /**
     * @param  array{status: string, status_label: string, failure_reason: string, platform: string}|null  $bridge  Bot lifecycle sub-object for a bridged stream; null for an encoder.
     * @param  array<string>  $availableActions  Action slugs from data.meta.available_actions.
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

    /**
     * Flatten a JSON:API live-stream resource object into a flat DTO. Works for
     * both the plain `LiveStreamResource` and the `LiveStreamCredentialResource`
     * (the latter adds `attributes.ingest`).
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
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
