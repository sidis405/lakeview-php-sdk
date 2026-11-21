<?php

declare(strict_types=1);

/*
| A file over 300 lines does more than one job and is hard to read in one sitting.
| Split it before it grows, and put new behaviour in its own class.
*/

const SOURCE_FILE_LINE_LIMIT = 300;

it('keeps every file in src/ at or under 300 lines', function (): void {
    $long = [];
    foreach (sourceFiles() as $path) {
        $lines = count(file(dirname(__DIR__, 2).'/'.$path));
        if ($lines > SOURCE_FILE_LINE_LIMIT) {
            $long[] = $path;
        }
    }

    expect($long)->toBe([], 'Split these files: they are over '.SOURCE_FILE_LINE_LIMIT.' lines.');
});
