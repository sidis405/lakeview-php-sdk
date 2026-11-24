<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\LiveHostPreviewGrantData;
use Lakeview\Sdk\Data\LivePlaybackData;
use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Data\RestreamDestinationData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\LiveStreams\AddRestreamDestinationRequest;
use Lakeview\Sdk\Requests\LiveStreams\ChangeRestreamDestinationRequest;
use Lakeview\Sdk\Requests\LiveStreams\CreateHostPreviewGrantRequest;
use Lakeview\Sdk\Requests\LiveStreams\CreateLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\CreateMeetingBridgeRequest;
use Lakeview\Sdk\Requests\LiveStreams\EndLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\GetLivePlaybackRequest;
use Lakeview\Sdk\Requests\LiveStreams\GetLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\GoLiveRequest;
use Lakeview\Sdk\Requests\LiveStreams\ListLiveStreamsRequest;
use Lakeview\Sdk\Requests\LiveStreams\ListRestreamDestinationsRequest;
use Lakeview\Sdk\Requests\LiveStreams\RemoveRestreamDestinationRequest;
use Saloon\Http\BaseResource;
use SensitiveParameter;

/**
 * Every method throws {@see LakeviewRequestException} on a 4xx or 5xx response.
 */
class LiveStreamsResource extends BaseResource
{
    use SendsTypedRequests;

    /** @return list<LiveStreamData> */
    public function list(): array
    {
        return $this->sendForList(new ListLiveStreamsRequest, LiveStreamData::class);
    }

    public function get(string $liveStreamId): LiveStreamData
    {
        return $this->sendFor(new GetLiveStreamRequest($liveStreamId), LiveStreamData::class);
    }

    /**
     * Only this response carries the ingest credentials (`ingestServerUrl`,
     * `ingestStreamKey`); store them now. A reserve accepts only `normal` for `latency_tier`.
     * Reads can also return `realtime`, which only meeting streams use.
     * `custom_fields` holds values by field key and must fit the field schema: `field_schema_id`,
     * or your Team's default schema without it. Send `custom_fields` whenever you send `field_schema_id`.
     *
     * @param  array{title: string, dvr_mode?: bool, latency_tier?: string, field_schema_id?: int, custom_fields?: array<string, mixed>}  $payload
     */
    public function reserve(array $payload): LiveStreamData
    {
        return $this->sendFor(new CreateLiveStreamRequest($payload), LiveStreamData::class);
    }

    public function goLive(string $liveStreamId): LiveStreamData
    {
        return $this->sendFor(new GoLiveRequest($liveStreamId), LiveStreamData::class);
    }

    public function end(string $liveStreamId): LiveStreamData
    {
        return $this->sendFor(new EndLiveStreamRequest($liveStreamId), LiveStreamData::class);
    }

    /**
     * `restream_from` is the id of an earlier live stream of yours. Its restream destinations
     * are copied to the new stream, stream keys included, so an event you move to a new time
     * keeps pushing to the same places.
     *
     * `screen_share` says where the participants' video goes while someone shares their screen:
     * `overlap`, `beside` (the default) or `hide`. To change it before the meeting, cancel and
     * book again.
     *
     * `in_english`: true gives the meeting a live transcript; false skips it, and
     * captions are made from the recording afterwards.
     *
     * `custom_fields` and `field_schema_id` work as they do on `reserve()`.
     *
     * @param  array{title: string, meeting_url: string, layout: string, start: string, in_english: bool, scheduled_start_at?: string|null, restream_from?: string|null, screen_share?: 'overlap'|'beside'|'hide'|null, field_schema_id?: int, custom_fields?: array<string, mixed>}  $payload
     */
    public function meeting(array $payload): LiveStreamData
    {
        return $this->sendFor(new CreateMeetingBridgeRequest($payload), LiveStreamData::class);
    }

    /**
     * `$sessionRef` is your own id for the room session. The server echoes it back for
     * your bookkeeping and drops a malformed or over-long value. It does not restrict playback.
     */
    public function playback(string $liveStreamId, ?string $sessionRef = null): LivePlaybackData
    {
        return $this->sendFor(new GetLivePlaybackRequest($liveStreamId, $sessionRef), LivePlaybackData::class);
    }

    /** A single-use, 120-second grant for the owner's own preview; get a new one for each swap. */
    public function hostPreviewGrant(string $liveStreamId): LiveHostPreviewGrantData
    {
        return $this->sendFor(new CreateHostPreviewGrantRequest($liveStreamId), LiveHostPreviewGrantData::class);
    }

    /** @return list<RestreamDestinationData> */
    public function restreamDestinations(string $liveStreamId): array
    {
        return $this->sendForList(new ListRestreamDestinationsRequest($liveStreamId), RestreamDestinationData::class);
    }

    /**
     * Up to 5 per live stream. A change takes effect the next time the feed connects.
     *
     * @param  array{label: string, platform: string, url: string, stream_key: string}  $payload
     */
    public function addRestreamDestination(string $liveStreamId, #[SensitiveParameter] array $payload): RestreamDestinationData
    {
        return $this->sendFor(new AddRestreamDestinationRequest($liveStreamId, $payload), RestreamDestinationData::class);
    }

    /**
     * Send only the fields that change; a `stream_key` replaces the old key.
     *
     * @param  array{label?: string, url?: string, stream_key?: string}  $payload
     */
    public function changeRestreamDestination(string $liveStreamId, string $restreamDestinationId, #[SensitiveParameter] array $payload): RestreamDestinationData
    {
        return $this->sendFor(new ChangeRestreamDestinationRequest($liveStreamId, $restreamDestinationId, $payload), RestreamDestinationData::class);
    }

    public function removeRestreamDestination(string $liveStreamId, string $restreamDestinationId): void
    {
        $this->sendForNoContent(new RemoveRestreamDestinationRequest($liveStreamId, $restreamDestinationId));
    }
}
