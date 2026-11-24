<?php

declare(strict_types=1);

function fieldSchemaResource(string $id = '12', string $name = 'Webinars'): array
{
    return [
        'id' => $id,
        'type' => 'field-schemas',
        'attributes' => [
            'team_id' => 42,
            'name' => $name,
            'is_default' => true,
            'fields' => [
                ['key' => 'partner', 'label' => 'Partner', 'type' => 'text', 'required' => true, 'multiple' => false, 'choices' => []],
                ['key' => 'region', 'label' => 'Region', 'type' => 'choice', 'required' => false, 'multiple' => false, 'choices' => ['emea', 'apac']],
            ],
        ],
    ];
}
