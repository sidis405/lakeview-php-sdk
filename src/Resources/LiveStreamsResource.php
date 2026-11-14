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
 * The Live Streams resource grouping.
 *
 * Reached via `Lakeview::liveStreams()` (or `$lakeview->liveStreams()`). Each
 * method maps a natural operation name to the underlying Request, so callers
 * never construct Request objects directly. Every method throws
 * {@see LakeviewRequestException} if the server returns a 4xx or 5xx response.
 */
class LiveStreamsResource extends BaseResource
{
    /**
     * List the caller's Live Streams.
     *
     * @return PaginatedCollection<LiveStreamData>
     */
    public function list(): PaginatedCollection
    {
        /** @var PaginatedCollection<LiveStreamData> */
        return $this->connector->send(new ListLiveStreamsRequest)->throw()->dto();
    }

    /**
     * Fetch a single Live Stream by its ID.
     */
    public function get(string $liveStreamId): LiveStreamData
    {
        /** @var LiveStreamData */
        return $this->connector->send(new GetLiveStreamRequest($liveStreamId))->throw()->dto();
    }

    /**
     * Reserve an encoder Live Stream. The returned DTO carries the one-time
     * ingest credential (`ingestServerUrl` and `ingestStreamKey`), which the API
     * discloses only on this reserve response.
     *
     * `latency_tier` accepts `normal` or `low_latency` here; `realtime` is
     * rejected on encoder reserve because the v1 relay plane is bridged/meeting
     * streams only, though reads can surface `realtime` after the server mints
     * it for a meeting stream.
     *
     * @param  array{title: string, dvr_mode?: bool, latency_tier?: string}  $payload  The reserve body.
     */
    public function reserve(array $payload): LiveStreamData
    {
        /** @var LiveStreamData */
        return $this->connector->send(new CreateLiveStreamRequest($payload))->throw()->dto();
    }

    /**
     * Bring a reserved Live Stream live.
     */
    public function goLive(string $liveStreamId): LiveStreamData
    {
        /** @var LiveStreamData */
        return $this->connector->send(new GoLiveRequest($liveStreamId))->throw()->dto();
    }

    /**
     * End a live Live Stream.
     */
    public function end(string $liveStreamId): LiveStreamData
    {
        /** @var LiveStreamData */
        return $this->connector->send(new EndLiveStreamRequest($liveStreamId))->throw()->dto();
    }

    /**
     * Bring a meeting live through the bridge.
     *
     * @param  array{title: string, meeting_url: string, layout: string, start: string, scheduled_start_at?: string|null}  $payload  The bridge create body.
     */
    public function meeting(array $payload): LiveStreamData
    {
        /** @var LiveStreamData */
        return $this->connector->send(new CreateMeetingBridgeRequest($payload))->throw()->dto();
    }

    /**
     * Resolve playback for a Live Stream. Pass `$sessionRef` to bind the
     * resolution to a viewer session (maps to `?session_ref=...`); the server
     * echoes it back on the resolved resource.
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
