<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A tag in use on at least one Video. `$name` is the cleaned form Lakeview saves:
 * lowercase words joined by hyphens.
 */
final readonly class TagData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $name,
        public int $teamId,
        public ?CreatedByData $createdBy,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            name: $attrs->string('name'),
            teamId: $attrs->requiredInt('team_id'),
            createdBy: $attrs->nullableInto('created_by', CreatedByData::fromArray(...)),
        );
    }
}
