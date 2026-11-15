<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Turns a DTO into a plain array, converting nested DTOs too. Enums and dates need no
 * handling, because the DTOs hold only scalars, arrays and other DTOs.
 */
trait SerializesToArray
{
    /**
     * The output includes secrets when the DTO holds one (ApiTokenData::$plainTextToken,
     * WebhookEndpointData::$signingSecret, WebhookSecretData::$signingSecret,
     * LiveStreamData::$ingestStreamKey). Never log the array for those DTOs.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_map(self::normalizeValue(...), get_object_vars($this));
    }

    private static function normalizeValue(mixed $value): mixed
    {
        if (is_object($value) && method_exists($value, 'toArray')) {
            return $value->toArray();
        }

        if (is_array($value)) {
            return array_map(self::normalizeValue(...), $value);
        }

        return $value;
    }
}
