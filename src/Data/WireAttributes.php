<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Lakeview\Sdk\Exceptions\MissingWireFieldException;

/**
 * Reads one JSON object from the wire. A nullable read gives null when the key is
 * absent or null, and casts any other value. A required read throws when it is.
 *
 * @internal
 */
final readonly class WireAttributes
{
    /**
     * @param  array<array-key, mixed>  $values
     * @param  array<array-key, mixed>  $resource
     */
    public function __construct(private array $values, private array $resource = []) {}

    /**
     * Reads the `attributes` of a JSON:API resource.
     *
     * @param  array<array-key, mixed>  $resource
     */
    public static function ofResource(array $resource): self
    {
        return new self((array) ($resource['attributes'] ?? []), $resource);
    }

    /**
     * The id of the resource given to `ofResource()`.
     *
     * @throws MissingWireFieldException
     */
    public function id(): string
    {
        return (string) ($this->resource['id'] ?? throw new MissingWireFieldException('id'));
    }

    public function has(string $key): bool
    {
        return isset($this->values[$key]);
    }

    public function raw(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }

    /**
     * The required reads below are for a field the API always sends. An absent or null
     * value throws instead of reading as `''`, `0` or `false`.
     *
     * @throws MissingWireFieldException
     */
    public function string(string $key): string
    {
        return (string) $this->required($key);
    }

    /** @throws MissingWireFieldException */
    public function int(string $key): int
    {
        return (int) $this->required($key);
    }

    /** @throws MissingWireFieldException */
    public function float(string $key): float
    {
        return (float) $this->required($key);
    }

    /** @throws MissingWireFieldException */
    public function bool(string $key): bool
    {
        return (bool) $this->required($key);
    }

    public function nullableString(string $key): ?string
    {
        return isset($this->values[$key]) ? (string) $this->values[$key] : null;
    }

    /**
     * A field the API always sends but may send as null, where null has a meaning of
     * its own (a `next_cursor` of null says no page follows). Only an absent key throws.
     *
     * @throws MissingWireFieldException
     */
    public function sentNullableString(string $key): ?string
    {
        if (! array_key_exists($key, $this->values)) {
            throw new MissingWireFieldException($key);
        }

        return $this->nullableString($key);
    }

    public function nullableInt(string $key): ?int
    {
        return isset($this->values[$key]) ? (int) $this->values[$key] : null;
    }

    public function nullableFloat(string $key): ?float
    {
        return isset($this->values[$key]) ? (float) $this->values[$key] : null;
    }

    public function nullableBool(string $key): ?bool
    {
        return isset($this->values[$key]) ? (bool) $this->values[$key] : null;
    }

    /**
     * The value only when the wire sent a string. Nothing is cast, so a number in
     * an error body reads as null, not as its digits.
     */
    public function stringOrNull(string $key): ?string
    {
        $value = $this->values[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws MissingWireFieldException
     */
    public function array(string $key): array
    {
        return (array) $this->required($key);
    }

    /**
     * Null unless the wire sent an array.
     *
     * @return array<array-key, mixed>|null
     */
    public function nullableArray(string $key): ?array
    {
        $value = $this->values[$key] ?? null;

        return is_array($value) ? $value : null;
    }

    /**
     * A nested object handed to a DTO's reader, or null unless the wire sent an array.
     *
     * @template T
     *
     * @param  callable(array<array-key, mixed>): T  $reader
     * @return T|null
     */
    public function nullableInto(string $key, callable $reader): mixed
    {
        $value = $this->nullableArray($key);

        return $value === null ? null : $reader($value);
    }

    /**
     * @return list<string>
     *
     * @throws MissingWireFieldException
     */
    public function stringList(string $key): array
    {
        return array_values(array_map(strval(...), $this->array($key)));
    }

    /**
     * The nested object at the key, or an empty one when the wire sent no array.
     */
    public function object(string $key): self
    {
        return new self($this->nullableArray($key) ?? []);
    }

    private function required(string $key): mixed
    {
        return $this->values[$key] ?? throw new MissingWireFieldException($key);
    }
}
