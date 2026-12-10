<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\ScreeningData;
use Lakeview\Sdk\Data\ScreeningPlaybackData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\ListPagingException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\Screenings\CancelScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\CreateScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\GetScreeningPlaybackRequest;
use Lakeview\Sdk\Requests\Screenings\GetScreeningRequest;
use Lakeview\Sdk\Requests\Screenings\ListScreeningsRequest;
use Lakeview\Sdk\Requests\Screenings\UpdateScreeningRequest;
use Saloon\Http\BaseResource;

/**
 * Screenings play your stored Videos on Lakeview's server clock with the regular player: a
 * premiere, "go live now", or a 24/7 channel. Creating and changing one needs the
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
     * Books a premiere (`video_id`) or a list (`items`, with `loops` for a 24/7 channel).
     * `starts_at` is an ISO 8601 time with an offset or `Z`; null or absent starts it now,
     * and the answer is then `playing`. Each Video must be ready to play and have a length,
     * or the answer is a 422. The Pro plan keeps one looping Screening at a time (a 422 on
     * `loops`). Pass your own `$idempotencyKey` when a retry can come from a new call.
     *
     * @param  array{title: string, label?: string|null, starts_at?: string|null, loops?: bool, video_id?: string, items?: list<array{video_id: string}>}  $payload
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
     * `$playback->passRequest($viewerRef)` to `$playback->passUrl`.
     */
    public function playback(string $screeningId): ScreeningPlaybackData
    {
        return $this->sendFor(new GetScreeningPlaybackRequest($screeningId));
    }
}
