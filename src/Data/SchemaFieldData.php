<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * One custom field of a field schema. `key` is its name in `custom_fields`. `type` is `text`,
 * `number`, `boolean`, `choice` or `choices`; `multiple` means it takes a list of values.
 */
final readonly class SchemaFieldData
{
    use SerializesToArray;

    /**
     * @param  list<string>  $choices  The allowed values of a choice field; empty for any other type.
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $type,
        public bool $required,
        public bool $multiple,
        public array $choices,
    ) {}

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $wire = new WireAttributes($data);

        return new self(
            key: $wire->string('key'),
            label: $wire->string('label'),
            type: $wire->string('type'),
            required: $wire->bool('required'),
            multiple: $wire->bool('multiple'),
            choices: $wire->stringList('choices'),
        );
    }
}
