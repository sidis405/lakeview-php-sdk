<?php

declare(strict_types=1);

/*
| A DTO reads the wire through WireAttributes, and a request hydrates its DTO
| through oneFrom() or listFrom(). Each wire rule is then written once, and a
| hand-typed copy cannot drift from it.
*/

it('reads the wire through the shared reader and hydrate helpers', function (string $directory, string $pattern, string $instead): void {
    $offenders = array_values(array_filter(
        sourceFiles($directory),
        static fn (string $path): bool => str_contains((string) file_get_contents(dirname(__DIR__, 2).'/'.$path), $pattern),
    ));

    expect($offenders)->toBe([], "Use {$instead} instead of `{$pattern}`.");
})->with([
    'DTO attribute casts' => ['src/Data', 'isset($attrs[', 'WireAttributes'],
    'single-item hydration' => ['src/Requests', "(array) \$response->json('data')", 'HydratesData::oneFrom()'],
]);
