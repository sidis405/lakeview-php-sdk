<?php

declare(strict_types=1);

/*
| A file over 300 lines does more than one job and is hard to read in one sitting.
| Split it before it grows, and put new behaviour in its own class.
*/

const SOURCE_FILE_LINE_LIMIT = 300;

/**
 * Files allowed over the limit until they are split, as paths from the repo root.
 * This list only shrinks. Never add to it: split the file instead.
 *
 * @var list<string>
 */
const GRANDFATHERED_LONG_SOURCE_FILES = [];

it('keeps every file in src/ at or under 300 lines', function (): void {
    $long = [];
    foreach (sourceFiles() as $path) {
        $lines = count(file(dirname(__DIR__, 2).'/'.$path));
        if ($lines > SOURCE_FILE_LINE_LIMIT) {
            $long[] = $path;
        }
    }

    expect(array_values(array_diff($long, GRANDFATHERED_LONG_SOURCE_FILES)))->toBe([], 'Split these files: they are over '.SOURCE_FILE_LINE_LIMIT.' lines.')
        ->and(array_values(array_diff(GRANDFATHERED_LONG_SOURCE_FILES, $long)))->toBe([], 'These files are at or under the limit: remove them from the list.');
});
