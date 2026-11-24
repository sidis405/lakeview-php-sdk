<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * `pollAfterSeconds` comes from the response's top-level `meta`, because the import's
 * attributes carry no poll hint.
 */
final readonly class ImportData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $type,
        public string $status,
        public ?int $rollupTotal,
        public ?int $rollupLanded,
        public ?int $rollupFailed,
        public ?int $rollupSkipped,
        public ?int $pollAfterSeconds,
        public int $teamId,
        public ?CreatedByData $createdBy,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $documentMeta
     */
    public static function fromJsonApi(array $data, array $documentMeta = []): self
    {
        $attrs = WireAttributes::ofResource($data);

        $rollup = $attrs->object('rollup');

        return new self(
            id: $attrs->id(),
            type: $attrs->string('type'),
            status: $attrs->string('status'),
            rollupTotal: $rollup->nullableInt('total'),
            rollupLanded: $rollup->nullableInt('landed'),
            rollupFailed: $rollup->nullableInt('failed'),
            rollupSkipped: $rollup->nullableInt('skipped'),
            pollAfterSeconds: new WireAttributes($documentMeta)->nullableInt('poll_after_seconds'),
            teamId: $attrs->requiredInt('team_id'),
            createdBy: $attrs->nullableInto('created_by', CreatedByData::fromArray(...)),
        );
    }
}
