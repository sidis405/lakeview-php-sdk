<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\WireAttributes;

$wire = new WireAttributes([
    'null' => null,
    'zero' => 0,
    'empty' => '',
    'false' => false,
    'numeric' => '12',
    'text' => 'abc',
    'list' => [1, 'b'],
]);

it('reads each wire value the way the DTOs cast it', function (string $method, string $key, mixed $expected) use ($wire): void {
    expect($wire->{$method}($key))->toBe($expected);
})->with([
    'absent string' => ['string', 'absent', ''],
    'null string' => ['string', 'null', ''],
    'zero string' => ['string', 'zero', '0'],
    'false string' => ['string', 'false', ''],
    'absent int' => ['int', 'absent', 0],
    'numeric int' => ['int', 'numeric', 12],
    'text int' => ['int', 'text', 0],
    'absent bool' => ['bool', 'absent', false],
    'zero bool' => ['bool', 'zero', false],
    'empty bool' => ['bool', 'empty', false],
    'text bool' => ['bool', 'text', true],
    'absent nullable string' => ['nullableString', 'absent', null],
    'null nullable string' => ['nullableString', 'null', null],
    'zero nullable string' => ['nullableString', 'zero', '0'],
    'empty nullable string' => ['nullableString', 'empty', ''],
    'false nullable string' => ['nullableString', 'false', ''],
    'absent nullable int' => ['nullableInt', 'absent', null],
    'zero nullable int' => ['nullableInt', 'zero', 0],
    'empty nullable int' => ['nullableInt', 'empty', 0],
    'numeric nullable int' => ['nullableInt', 'numeric', 12],
    'absent nullable float' => ['nullableFloat', 'absent', null],
    'zero nullable float' => ['nullableFloat', 'zero', 0.0],
    'null nullable bool' => ['nullableBool', 'null', null],
    'false nullable bool' => ['nullableBool', 'false', false],
    'zero nullable bool' => ['nullableBool', 'zero', false],
    'text nullable bool' => ['nullableBool', 'text', true],
    'string or null keeps a string' => ['stringOrNull', 'text', 'abc'],
    'string or null refuses a number' => ['stringOrNull', 'zero', null],
    'string or null refuses false' => ['stringOrNull', 'false', null],
    'absent array' => ['array', 'absent', []],
    'text array' => ['array', 'text', ['abc']],
    'list array' => ['array', 'list', [1, 'b']],
    'text nullable array' => ['nullableArray', 'text', null],
    'null nullable array' => ['nullableArray', 'null', null],
    'list nullable array' => ['nullableArray', 'list', [1, 'b']],
    'absent string list' => ['stringList', 'absent', []],
    'list string list' => ['stringList', 'list', ['1', 'b']],
    'text string list' => ['stringList', 'text', ['abc']],
]);

it('gives the default only for an absent or null key', function () use ($wire): void {
    expect($wire->string('null', 'none'))->toBe('none')
        ->and($wire->string('empty', 'none'))->toBe('')
        ->and($wire->int('null', 5))->toBe(5)
        ->and($wire->int('zero', 5))->toBe(0)
        ->and($wire->bool('null', true))->toBeTrue()
        ->and($wire->bool('false', true))->toBeFalse();
});

it('reads a nested object, and an empty one when the wire sent no array', function (): void {
    $wire = new WireAttributes(['cost' => ['amount' => '3'], 'text' => 'abc']);

    expect($wire->object('cost')->nullableInt('amount'))->toBe(3)
        ->and($wire->object('text')->nullableInt('amount'))->toBeNull()
        ->and($wire->object('absent')->nullableInt('amount'))->toBeNull();
});

it('reads a required field as a direct array read does', function () use ($wire): void {
    expect($wire->requiredString('zero'))->toBe('0')
        ->and($wire->requiredInt('numeric'))->toBe(12);

    set_error_handler(static fn (int $level, string $message): never => throw new ErrorException($message));
    try {
        expect(fn (): string => $wire->requiredString('absent'))->toThrow(ErrorException::class, 'Undefined array key "absent"');
    } finally {
        restore_error_handler();
    }
});

it('tells a present value from an absent or null one, and hands it over uncast', function () use ($wire): void {
    expect($wire->has('zero'))->toBeTrue()
        ->and($wire->has('null'))->toBeFalse()
        ->and($wire->has('absent'))->toBeFalse()
        ->and($wire->raw('numeric'))->toBe('12')
        ->and($wire->raw('absent'))->toBeNull();
});
