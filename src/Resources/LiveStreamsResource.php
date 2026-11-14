<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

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
    /** @return PaginatedCollection<LiveStreamData> */
    public function list(): PaginatedCollection
    {
        /** @var PaginatedCollection<LiveStreamData> */
        return $this->connector->send(new ListLiveStreamsRequest)->throw()->dto();
    }

    public function get(string $liveStreamId): LiveStreamData
    {
        /** @var LiveStreamData */
        return $this->connector->send(new GetLiveStreamRequest($liveStreamId))->throw()->dto();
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
        /** @var LiveStreamData */
        return $this->connector->send(new CreateLiveStreamRequest($payload))->throw()->dto();
    }

    public function goLive(string $liveStreamId): LiveStreamData
    {
        /** @var LiveStreamData */
        return $this->connector->send(new GoLiveRequest($liveStreamId))->throw()->dto();
    }

    public function end(string $liveStreamId): LiveStreamData
    {
        /** @var LiveStreamData */
        return $this->connector->send(new EndLiveStreamRequest($liveStreamId))->throw()->dto();
    }

    /** @param  array{title: string, meeting_url: string, layout: string, start: string, scheduled_start_at?: string|null}  $payload */
    public function meeting(array $payload): LiveStreamData
    {
        /** @var LiveStreamData */
        return $this->connector->send(new CreateMeetingBridgeRequest($payload))->throw()->dto();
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

        /** @var LivePlaybackData */
        return $this->connector->send($request)->throw()->dto();
    }
}
