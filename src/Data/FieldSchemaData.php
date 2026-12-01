<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The custom fields a Video or Live Stream can carry.
 */
final readonly class FieldSchemaData
{
    use SerializesToArray;

    /**
     * @param  list<SchemaFieldData>  $fields  In the order the dashboard shows them.
     */
    public function __construct(
        public string $id,
        public int $teamId,
        public string $name,
        public bool $isDefault,
        public array $fields,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            teamId: $attrs->int('team_id'),
            name: $attrs->string('name'),
            isDefault: $attrs->bool('is_default'),
            fields: array_map(SchemaFieldData::fromArray(...), array_values($attrs->array('fields'))),
        );
    }
}
