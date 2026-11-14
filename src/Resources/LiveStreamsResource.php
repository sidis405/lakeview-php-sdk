<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\LivePlaybackData;
use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\LiveStreams\CreateLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\CreateMeetingBridgeRequest;
use Lakeview\Sdk\Requests\LiveStreams\EndLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\GetLivePlaybackRequest;
use Lakeview\Sdk\Requests\LiveStreams\GetLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\GoLiveRequest;
use Lakeview\Sdk\Requests\LiveStreams\ListLiveStreamsRequest;
use Saloon\Http\BaseResource;

/**
 * Every method throws {@see LakeviewRequestException} on a 4xx or 5xx response.
 */
class LiveStreamsResource extends BaseResource
{
    use SendsTypedRequests;

    /** @return PaginatedCollection<LiveStreamData> */
    public function list(): PaginatedCollection
    {
        return $this->sendForCollection(new ListLiveStreamsRequest, LiveStreamData::class);
    }

    public function get(string $liveStreamId): LiveStreamData
    {
        return $this->sendFor(new GetLiveStreamRequest($liveStreamId), LiveStreamData::class);
    }

    /**
     * The ingest credential (`ingestServerUrl`, `ingestStreamKey`) is only disclosed
     * on this response. `latency_tier` is `normal` or `low_latency`; `realtime` is
     * meeting streams only, so reads can still return it.
     *
     * @param  array{title: string, dvr_mode?: bool, latency_tier?: string}  $payload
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

    /** @param  array{title: string, meeting_url: string, layout: string, start: string, scheduled_start_at?: string|null}  $payload */
    public function meeting(array $payload): LiveStreamData
    {
        return $this->sendFor(new CreateMeetingBridgeRequest($payload), LiveStreamData::class);
    }

    /**
     * `$sessionRef` binds the playback to a viewer session; the server echoes it back.
     */
    public function playback(string $liveStreamId, ?string $sessionRef = null): LivePlaybackData
    {
        $request = new GetLivePlaybackRequest($liveStreamId);

        if ($sessionRef !== null) {
            $request->query()->add('session_ref', $sessionRef);
        }

        return $this->sendFor($request, LivePlaybackData::class);
    }
}
