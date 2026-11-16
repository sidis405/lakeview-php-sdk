<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

trait IndexesIncluded
{
    /**
     * Keys a JSON:API `included` array by type, then id, so a DTO can look up the
     * resources its relationships name. Entries without a type or id are skipped.
     *
     * @param  array<int, array<string, mixed>>  $included
     * @return array<string, array<string, array<string, mixed>>>
     */
    private static function indexIncluded(array $included): array
    {
        $index = [];
        foreach ($included as $resource) {
            $type = (string) ($resource['type'] ?? '');
            $id = (string) ($resource['id'] ?? '');
            if ($type !== '' && $id !== '') {
                $index[$type][$id] = $resource;
            }
        }

        return $index;
    }
}
