<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\HlsLinkData;
use Lakeview\Sdk\Data\ScreeningData;
use Lakeview\Sdk\Data\ScreeningPlaybackData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\ListPagingException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\Screenings\CancelScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\CreateHlsLinkRequest;
use Lakeview\Sdk\Requests\Screenings\CreateScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\GetScreeningPlaybackRequest;
use Lakeview\Sdk\Requests\Screenings\GetScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\ListHlsLinksRequest;
use Lakeview\Sdk\Requests\Screenings\ListScreeningsRequest;
use Lakeview\Sdk\Requests\Screenings\UpdateScreeningRequest;
use Lakeview\Sdk\Requests\Videos\DeleteWatchLinkRequest;
use Saloon\Http\BaseResource;

/**
 * Screenings play your stored Videos with the regular player: a premiere, "go live now" or a
 * 24/7 channel on Lakeview's server clock, or a playlist with no clock. A playlist or a channel
 * also has HLS links that outside players play. Creating and changing one needs the
 * `screenings` Plan feature (a 402 without it); reading, cancelling and playback do not, so
 * booked Screenings keep playing after a downgrade.
 *
 * Every method throws {@see LakeviewRequestException} on a 4xx or 5xx response, and
 * {@see MissingFieldException} when the response leaves out a field the API always sends.
 */
class ScreeningsResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * Every Screening of your Team, newest first. The server pages this list; the SDK reads
     * every page.
     *
     * @return list<ScreeningData>
     *
     * @throws ListPagingException When a page has no items before the last page, or the list keeps changing (retryable).
     */
    public function list(): array
    {
        return $this->sendForAllPages(fn (): ListScreeningsRequest => new ListScreeningsRequest);
    }

    public function get(string $screeningId): ScreeningData
    {
        return $this->sendFor(new GetScreeningRequest($screeningId));
    }

    /**
     * Books a premiere (`video_id`) or a list (`items`, with `loops` for a 24/7 channel, or
     * `clock` false for a playlist, which takes no `starts_at`).
     * `starts_at` is an ISO 8601 time with an offset or `Z`; null or absent starts it now,
     * and the answer is then `playing`. Each Video must be ready to play and have a length,
     * or the answer is a 422. The Pro plan keeps one looping Screening at a time (a 422 on
     * `loops`). Pass your own `$idempotencyKey` when a retry can come from a new call.
     *
     * @param  array{title: string, label?: string|null, starts_at?: string|null, loops?: bool, clock?: bool, video_id?: string, items?: list<array{video_id: string}>}  $payload
     */
    public function create(array $payload, ?string $idempotencyKey = null): ScreeningData
    {
        return $this->sendFor(new CreateScreeningRequest($payload, $idempotencyKey));
    }

    /**
     * Changes the start time (only before the Screening starts), the list or loop (while it
     * plays, only for a channel: the Video playing now plays to its end, then the new list
     * goes on), the title or the label (at once). A field left out stays as it is. Any other
     * change to a playing, ended or cancelled Screening is a 409.
     *
     * @param  array{starts_at?: string, items?: list<array{video_id: string}>, loops?: bool, title?: string, label?: string|null}  $payload
     */
    public function update(string $screeningId, array $payload): ScreeningData
    {
        return $this->sendFor(new UpdateScreeningRequest($screeningId, $payload));
    }

    /** Stops the Screening at once. Cancelling it again is harmless; an ended one is a 409. */
    public function cancel(string $screeningId): ScreeningData
    {
        return $this->sendFor(new CancelScreeningRequest($screeningId));
    }

    /**
     * Where a viewer's player asks for its pass. The player POSTs
     * `$playback->passRequest($viewerRef)` to `$playback->passUrl`. A playlist (`clock` false)
     * has no pass and answers 409: it plays only through its HLS links.
     */
    public function playback(string $screeningId): ScreeningPlaybackData
    {
        return $this->sendFor(new GetScreeningPlaybackRequest($screeningId));
    }

    /**
     * The playlist's or channel's HLS links that still play, newest first, each with its
     * address.
     *
     * @return list<HlsLinkData>
     */
    public function hlsLinks(string $screeningId): array
    {
        return $this->sendFor(new ListHlsLinksRequest($screeningId));
    }

    /**
     * An address outside players play the playlist or channel from, end to end. `expiry` is
     * one of `1h`, `24h`, `7d`, `30d` or `none`. A premiere has no HLS links (a 422).
     *
     * @param  array{expiry: string, label?: ?string}  $attributes
     */
    public function createHlsLink(string $screeningId, array $attributes): HlsLinkData
    {
        return $this->sendFor(new CreateHlsLinkRequest($screeningId, $attributes));
    }

    /** The link stops playing within about a minute. Revoking twice is harmless. */
    public function revokeHlsLink(string $hlsLinkId): void
    {
        $this->sendForNoContent(new DeleteWatchLinkRequest($hlsLinkId));
    }
}
