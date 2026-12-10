<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Where a viewer's player asks for its pass. The player POSTs `passRequest()` as JSON to
 * `passUrl` and gets a pass for the Video playing now, with how far into it the clock is.
 * Before the Screening starts the pass is refused as `not_started`, and after one that does
 * not loop has ended, as `ended`. A Screening plays to anyone who has its id.
 */
final readonly class ScreeningPlaybackData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $screeningId,
        public string $passUrl,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            screeningId: $attrs->string('screening_id'),
            passUrl: $attrs->string('pass_url'),
        );
    }

    /**
     * The body to POST to `passUrl`. `$viewerRef` is your own id for the viewer: 1 to 200
     * printable ASCII characters other than `"` and `\`. Each one that plays gets its own
     * Viewer Row on the Video it watched.
     *
     * @return array{screening: string, viewer_ref?: string}
     */
    public function passRequest(?string $viewerRef = null): array
    {
        return $viewerRef === null
            ? ['screening' => $this->screeningId]
            : ['screening' => $this->screeningId, 'viewer_ref' => $viewerRef];
    }
}
