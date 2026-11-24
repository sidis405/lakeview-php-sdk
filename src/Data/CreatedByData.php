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
        if ($attrs->nullableArray('created_by') === null) {
            return null;
        }

        $maker = $attrs->object('created_by');

        return new self(
            type: $maker->requiredString('type'),
            id: $maker->requiredInt('id'),
        );
    }
}
