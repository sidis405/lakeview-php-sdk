<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class VideoTotalsData
{
    use SerializesToArray;

    /**
     * @param  ViewingTotalsData  $whole  Live and on demand together. A `viewer_ref` that watched both counts once.
     */
    public function __construct(
        public string $id,
        public LiveViewingTotalsData $live,
        public ViewingTotalsData $onDemand,
        public ViewingTotalsData $whole,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            live: LiveViewingTotalsData::fromArray($attrs->array('live')),
            onDemand: ViewingTotalsData::fromArray($attrs->array('on_demand')),
            whole: ViewingTotalsData::fromArray($attrs->array('whole')),
        );
    }
}
