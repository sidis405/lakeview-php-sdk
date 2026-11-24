<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The Maker of a resource: a person in the dashboard or an API Token. A resource's
 * `createdBy` is null once its Maker has been deleted.
 */
final readonly class CreatedByData
{
    use SerializesToArray;

    /**
     * @param  string  $type  `user` for a person, `api_key` for an API Token.
     * @param  int  $id  The id of that person or API Token.
     */
    public function __construct(
        public string $type,
        public int $id,
    ) {}

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $maker = new WireAttributes($data);

        return new self(
            type: $maker->requiredString('type'),
            id: $maker->requiredInt('id'),
        );
    }
}
