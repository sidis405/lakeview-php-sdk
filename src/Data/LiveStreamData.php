<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use SensitiveParameter;

/**
 * The stream key the encoder sends with is returned once, on the create response. It is null
 * on every later read.
 *
 * When a stream has ended and has no `$videoId` yet, `$recordingPending` says which case
 * it is: true means the recording is still being turned into a Video, false means none is coming.
 */
final readonly class LiveStreamData
{
    use SerializesToArray;

    /**
     * @param  array{status: string, status_label: string, failure_reason: ?string, platform: string, in_english: bool}|null  $bridge  Null for an encoder stream. `in_english` false means the meeting has no live transcript; captions come from the recording.
     * @param  array<string>  $availableActions
     * @param  list<RestreamDestinationData>  $restreamDestinations
     * @param  array<string, mixed>  $customFields  Values by field key; the keys come from the field schema.
     * @param  list<string>  $fieldMismatches  Keys of the custom fields whose value does not fit the field schema.
     */
    public function __construct(
        public string $id,
        public string $title,
        public string $status,
        public ?string $feederKind,
        public ?string $videoId,
        public ?string $watchUrl,
        public ?string $videoUrl,
        public ?bool $dvrMode,
        public ?bool $recordingPending,
        public ?string $latencyTier,
        public ?bool $feedConnected,
        public ?string $scheduledStartAt,
        public ?string $feedLastSeenAt,
        public ?string $reservedAt,
        public ?string $feedConnectedAt,
        public ?string $wentLiveAt,
        public ?string $endedAt,
        public ?string $archivedAt,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?array $bridge,
        public ?string $ingestServerUrl,
        #[SensitiveParameter] public ?string $ingestStreamKey,
        public array $availableActions,
        public array $restreamDestinations = [],
        public ?int $teamId = null,
        public ?CreatedByData $createdBy = null,
        public array $customFields = [],
        public ?int $fieldSchemaId = null,
        public array $fieldMismatches = [],
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        $meta = new WireAttributes((array) ($data['meta'] ?? []));

        $ingest = $attrs->object('ingest');

        return new self(
            id: (string) ($data['id'] ?? ''),
            title: $attrs->string('title'),
            status: $attrs->string('status'),
            feederKind: $attrs->nullableString('feeder_kind'),
            videoId: $attrs->nullableString('video_id'),
            watchUrl: $attrs->nullableString('watch_url'),
            videoUrl: $attrs->nullableString('video_url'),
            dvrMode: $attrs->nullableBool('dvr_mode'),
            recordingPending: $attrs->nullableBool('recording_pending'),
            latencyTier: $attrs->nullableString('latency_tier'),
            feedConnected: $attrs->nullableBool('feed_connected'),
            scheduledStartAt: $attrs->nullableString('scheduled_start_at'),
            feedLastSeenAt: $attrs->nullableString('feed_last_seen_at'),
            reservedAt: $attrs->nullableString('reserved_at'),
            feedConnectedAt: $attrs->nullableString('feed_connected_at'),
            wentLiveAt: $attrs->nullableString('went_live_at'),
            endedAt: $attrs->nullableString('ended_at'),
            archivedAt: $attrs->nullableString('archived_at'),
            createdAt: $attrs->nullableString('created_at'),
            updatedAt: $attrs->nullableString('updated_at'),
            bridge: self::bridge($attrs),
            ingestServerUrl: $ingest->nullableString('server_url'),
            ingestStreamKey: $ingest->nullableString('stream_key'),
            availableActions: $meta->array('available_actions'),
            restreamDestinations: array_map(
                static fn (array $destination): RestreamDestinationData => RestreamDestinationData::fromAttributes((string) $destination['id'], new WireAttributes($destination)),
                array_values($attrs->array('restream_destinations')),
            ),
            teamId: $attrs->nullableInt('team_id'),
            createdBy: CreatedByData::fromAttributes($attrs),
            customFields: $attrs->array('custom_fields'),
            fieldSchemaId: $attrs->nullableInt('field_schema_id'),
            fieldMismatches: $attrs->stringList('field_mismatches'),
        );
    }

    /** @return array{status: string, status_label: string, failure_reason: ?string, platform: string, in_english: bool}|null */
    private static function bridge(WireAttributes $attrs): ?array
    {
        if ($attrs->nullableArray('bridge') === null) {
            return null;
        }

        $wireBridge = $attrs->object('bridge');

        return [
            'status' => $wireBridge->string('status'),
            'status_label' => $wireBridge->string('status_label'),
            'failure_reason' => $wireBridge->nullableString('failure_reason'),
            'platform' => $wireBridge->string('platform'),
            'in_english' => $wireBridge->bool('in_english'),
        ];
    }
}
