<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The custom fields a Video or Live Stream can carry. A field's `key` is its name in
 * `custom_fields`. Its `type` is `text`, `number`, `boolean`, `choice` or `choices`.
 */
final readonly class FieldSchemaData
{
    use SerializesToArray;

    /**
     * @param  list<array{key: string, label: string, type: string, required: bool, multiple: bool, choices: list<string>}>  $fields  In the order the dashboard shows them.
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

        /** @var list<array{key: string, label: string, type: string, required: bool, multiple: bool, choices: list<string>}> $fields */
        $fields = array_values($attrs->array('fields'));

        return new self(
            id: $attrs->id(),
            teamId: $attrs->requiredInt('team_id'),
            name: $attrs->string('name'),
            isDefault: $attrs->bool('is_default'),
            fields: $fields,
        );
    }
}
