<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Saloon\Traits\Body\HasJsonBody;

/**
 * Sends the payload its constructor took as the JSON body. A folder or field schema
 * id string that is a whole number goes out as an integer: Lakeview takes integers, while
 * FolderData hands out its id as a string, so a caller may pass either. Any other
 * string goes out as it is, for the server to refuse.
 *
 * @internal
 */
trait SendsPayload
{
    use HasJsonBody;

    private const array INTEGER_ID_KEYS = ['folder_id', 'parent_id', 'field_schema_id'];

    /** @var array<string, mixed> */
    private readonly array $payload;

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        $body = $this->payload;

        foreach (self::INTEGER_ID_KEYS as $key) {
            $id = is_string($body[$key] ?? null) && ctype_digit($body[$key]) ? filter_var($body[$key], FILTER_VALIDATE_INT) : false;

            if ($id !== false) {
                $body[$key] = $id;
            }
        }

        return $body;
    }
}
