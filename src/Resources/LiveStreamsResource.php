<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\LiveHostPreviewGrantData;
use Lakeview\Sdk\Data\LivePlaybackData;
use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\LiveStreams\CreateHostPreviewGrantRequest;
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
     * `$sessionRef` is your own id for the room session. The server echoes it back for
     * your bookkeeping and drops a malformed or over-long value. It does not restrict playback.
     */
    public function playback(string $liveStreamId, ?string $sessionRef = null): LivePlaybackData
    {
        $request = new GetLivePlaybackRequest($liveStreamId);

        if ($sessionRef !== null) {
            $request->query()->add('session_ref', $sessionRef);
        }

        return $this->sendFor($request, LivePlaybackData::class);
    }

    /** A single-use, 120-second grant for the owner's own preview; get a new one for each swap. */
    public function hostPreviewGrant(string $liveStreamId): LiveHostPreviewGrantData
    {
        return $this->sendFor(new CreateHostPreviewGrantRequest($liveStreamId), LiveHostPreviewGrantData::class);
    }
}
