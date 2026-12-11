<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Tests\Support\Conformance;

use stdClass;

/**
 * The behaviour cases every Lakeview SDK runs, read from `conformance/cases`. The folder
 * is a copy: the cases are written in the SDK hub and copied here by its `sync.sh`.
 */
final class ConformanceCases
{
    /** @return array<string, array{0: array<string, mixed>}> A Pest dataset, keyed by case id. */
    public static function all(): array
    {
        $cases = [];

        foreach (glob(dirname(__DIR__, 3).'/conformance/cases/*.json') ?: [] as $file) {
            foreach (json_decode((string) file_get_contents($file), false, flags: JSON_THROW_ON_ERROR) as $case) {
                $cases[$case->id] = [self::withResponseBodies($case)];
            }
        }

        return $cases;
    }

    /**
     * Gives each scripted response its body as a string before the case becomes an array.
     * As a PHP array, an empty JSON object and an empty JSON list are the same thing, and
     * the SDK would be answered with `[]` where the case says `{}`.
     *
     * @return array<string, mixed>
     */
    private static function withResponseBodies(stdClass $case): array
    {
        foreach ($case->exchanges ?? [] as $exchange) {
            $response = $exchange->response;
            $response->body = property_exists($response, 'json')
                ? json_encode($response->json, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                : ($response->text ?? '');
        }

        return json_decode(json_encode($case, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    }
}
