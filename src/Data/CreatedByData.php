<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Who made a resource: a person in the dashboard or an API key.
 */
final readonly class CreatedByData
{
    use SerializesToArray;

    /**
     * @param  string  $type  `user` or `api_key`.
     */
    public function __construct(
        public string $type,
        public int $id,
    ) {}

    /**
     * Null once the person or key that made the resource has been deleted.
     */
    public static function fromAttributes(WireAttributes $attrs): ?self
    {
        $maker = $attrs->nullableArray('created_by');

        if ($maker === null) {
            return null;
        }

        $maker = new WireAttributes($maker);

        return new self(
            type: $maker->requiredString('type'),
            id: $maker->requiredInt('id'),
        );
    }
}
