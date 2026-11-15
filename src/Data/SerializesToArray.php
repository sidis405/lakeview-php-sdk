<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * No enum or DateTime handling because the DTOs only hold scalars, arrays and
 * other DTOs.
 */
trait SerializesToArray
{
    /**
     * Includes one-time credentials (ApiTokenData::$plainTextToken,
     * WebhookEndpointData::$signingSecret, WebhookSecretData::$signingSecret,
     * LiveStreamData::$ingestStreamKey). Do not log this output for those DTOs.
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
