<?php

declare(strict_types=1);

function fieldSchemaResource(): array
{
    return [
        'id' => '12',
        'type' => 'field-schemas',
        'attributes' => [
            'team_id' => 42,
            'name' => 'Webinars',
            'is_default' => true,
            'fields' => [
                ['key' => 'partner', 'label' => 'Partner', 'type' => 'text', 'required' => true, 'multiple' => false, 'choices' => []],
                ['key' => 'region', 'label' => 'Region', 'type' => 'choice', 'required' => false, 'multiple' => false, 'choices' => ['emea', 'apac']],
            ],
        ],
    ];
}
