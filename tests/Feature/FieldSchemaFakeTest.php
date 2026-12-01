<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\FieldSchemaData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\FieldSchemas\ListFieldSchemasRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('Lakeview::fieldSchemas()->list() reads the field schemas of the team', function (): void {
    Saloon::fake([
        ListFieldSchemasRequest::class => MockResponse::make(['data' => [fieldSchemaResource(), fieldSchemaResource('13', 'Podcasts')]], 200),
    ]);

    $schemas = Lakeview::fieldSchemas()->list();

    expect(array_map(fn (FieldSchemaData $schema): array => [$schema->id, $schema->name], $schemas))->toBe([['12', 'Webinars'], ['13', 'Podcasts']])
        ->and($schemas[0]->toArray())->toBe([
            'id' => '12',
            'teamId' => 42,
            'name' => 'Webinars',
            'isDefault' => true,
            'fields' => [
                ['key' => 'partner', 'label' => 'Partner', 'type' => 'text', 'required' => true, 'multiple' => false, 'choices' => []],
                ['key' => 'region', 'label' => 'Region', 'type' => 'choice', 'required' => false, 'multiple' => false, 'choices' => ['emea', 'apac']],
            ],
        ])
        ->and($schemas[0]->fields[1]->choices)->toBe(['emea', 'apac']);

    Saloon::assertSent(function (ListFieldSchemasRequest $request, Response $response): bool {
        $sent = $response->getPendingRequest();

        return $sent->getMethod() === Method::GET
            && $sent->getUrl() === 'https://withlakeview.com/api/v1/field-schemas'
            && $sent->query()->all() === [];
    });
});
