<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Recursive array serialization for the plain-PHP DTOs in this namespace.
 *
 * Reproduces the one behavior these DTOs used to borrow from
 * spatie/laravel-data: a `toArray()` that projects public properties onto an
 * array keyed by property name, converting nested DTOs into arrays and arrays
 * of DTOs into arrays of arrays. The DTOs only ever hold scalars, nulls, plain
 * arrays, and other DTOs from this namespace, so no enum/DateTime handling is
 * needed.
 */
trait SerializesToArray
{
    /**
     * Project the DTO onto an array keyed by property name.
     *
     * Security note: this includes every property, so DTOs that carry a one-time
     * credential — `ApiTokenData::$plainTextToken`, `WebhookSecretData::$signingSecret`,
     * `LiveStreamData::$ingestStreamKey`/`$ingestServerUrl` — expose that secret in the
     * result. That is by design (these values are revealed once at mint/rotate/reserve),
     * but do not log or persist `toArray()` output wholesale on those DTOs, or a live
     * credential rides along into your logs.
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
