<?php

declare(strict_types=1);

/** @return array<string, mixed> */
function restreamAttributes(): array
{
    return [
        'label' => 'LinkedIn company page',
        'platform' => 'linkedin',
        'url' => 'rtmps://live-api.linkedin.com/live',
        'key_set' => true,
        'state' => 'failing',
        'failure_reason' => 'connection refused',
        'state_changed_at' => '2026-11-21T10:00:00.000000Z',
    ];
}

/** @return array<string, mixed> */
function restreamResource(string $id = 'rd-1'): array
{
    return ['id' => $id, 'type' => 'restream-destinations', 'attributes' => restreamAttributes()];
}
