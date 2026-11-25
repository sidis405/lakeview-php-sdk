<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\LiveStreams\CreateLiveStreamRequest;
use Lakeview\Sdk\Requests\LiveStreams\CreateMeetingBridgeRequest;
use Lakeview\Sdk\Requests\LiveStreams\UpdateLiveStreamCustomFieldsRequest;
use Lakeview\Sdk\Requests\Videos\CreateVideoRequest;
use Lakeview\Sdk\Requests\Videos\ListVideosRequest;
use Lakeview\Sdk\Requests\Videos\UpdateVideoRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

it('hydrates the custom fields, the field schema and the not matching fields of a Video', function (): void {
    $video = VideoData::fromJsonApi(videoEnvelope(['not_matching_fields' => ['partner']])['data']);

    expect($video->customFields)->toBe(CUSTOM_FIELDS)
        ->and($video->fieldSchemaId)->toBe(12)
        ->and($video->notMatchingFields)->toBe(['partner']);
});

it('hydrates the custom fields, the field schema and the not matching fields of a Live Stream', function (): void {
    $stream = LiveStreamData::fromJsonApi(liveStreamResource(['not_matching_fields' => ['partner']]));

    expect($stream->customFields)->toBe(CUSTOM_FIELDS)
        ->and($stream->fieldSchemaId)->toBe(12)
        ->and($stream->notMatchingFields)->toBe(['partner']);
});

it('Lakeview::videos()->list() sends the custom field filters it is given', function (array $arguments, array $expectedQuery): void {
    Saloon::fake([
        ListVideosRequest::class => MockResponse::make(videoListPage([videoEnvelope()['data'], [...videoEnvelope(['custom_fields' => ['partner' => 'Globex']])['data'], 'id' => 'vid-2']], 1, 1), 200),
    ]);

    $videos = Lakeview::videos()->list(...$arguments);

    expect(array_map(fn (VideoData $video): array => [$video->id, $video->customFields], $videos))->toBe([['vid-1', CUSTOM_FIELDS], ['vid-2', ['partner' => 'Globex']]]);

    Saloon::assertSent(fn (ListVideosRequest $request, Response $response): bool => $response->getPendingRequest()->query()->all() === $expectedQuery);
})->with([
    'one value per field' => [
        ['customFields' => ['partner' => 'Acme', 'region' => 'emea']],
        ['filter[custom_fields.partner]' => 'Acme', 'filter[custom_fields.region]' => 'emea', 'page' => 1],
    ],
    'a yes or no field and a number field' => [
        ['customFields' => ['featured' => false, 'approved' => true, 'score' => 4]],
        ['filter[custom_fields.featured]' => 'false', 'filter[custom_fields.approved]' => 'true', 'filter[custom_fields.score]' => '4', 'page' => 1],
    ],
    'several values for one field' => [
        ['customFields' => ['speakers' => ['Ann', 'Bo']]],
        ['filter[custom_fields.speakers]' => ['Ann', 'Bo'], 'page' => 1],
    ],
    'fields with no value' => [
        ['customFieldsMissing' => ['partner', 'score']],
        ['filter[custom_fields_missing]' => 'partner,score', 'page' => 1],
    ],
    'only not matching fields' => [
        ['notMatchingFields' => true],
        ['filter[not_matching_fields]' => 'true', 'page' => 1],
    ],
    'together with a tag' => [
        ['tags' => ['demo'], 'customFields' => ['partner' => 'Acme'], 'notMatchingFields' => true],
        ['filter[tags]' => 'demo', 'filter[custom_fields.partner]' => 'Acme', 'filter[not_matching_fields]' => 'true', 'page' => 1],
    ],
]);

it('puts several values for one field in the URL as a repeated key', function (): void {
    Saloon::fake([
        ListVideosRequest::class => MockResponse::make(videoListPage([videoEnvelope()['data']], 1, 1), 200),
    ]);

    Lakeview::videos()->list(customFields: ['speakers' => ['Ann', 'Bo']]);

    Saloon::assertSent(function (ListVideosRequest $request, Response $response): bool {
        parse_str($response->getPsrRequest()->getUri()->getQuery(), $query);

        return $query['filter']['custom_fields.speakers'] === ['Ann', 'Bo'];
    });
});

it('Lakeview::videos()->create() sends the field schema and the custom fields', function (): void {
    Saloon::fake([
        CreateVideoRequest::class => MockResponse::make(videoEnvelope(), 201),
    ]);

    $video = Lakeview::videos()->create(['title' => 'Product demo', 'field_schema_id' => 12, 'custom_fields' => CUSTOM_FIELDS]);

    expect($video->customFields)->toBe(CUSTOM_FIELDS)
        ->and($video->fieldSchemaId)->toBe(12);

    Saloon::assertSent(fn (CreateVideoRequest $request): bool => $request->body()->all() === ['title' => 'Product demo', 'field_schema_id' => 12, 'custom_fields' => CUSTOM_FIELDS]);
});

it('Lakeview::videos()->update() sends the custom fields that replace the current ones', function (): void {
    Saloon::fake([
        UpdateVideoRequest::class => MockResponse::make(videoEnvelope(['custom_fields' => ['partner' => 'Globex']]), 200),
    ]);

    $video = Lakeview::videos()->update('vid-1', ['title' => 'Product demo', 'tags' => [], 'custom_fields' => ['partner' => 'Globex']]);

    expect($video->customFields)->toBe(['partner' => 'Globex']);

    Saloon::assertSent(fn (UpdateVideoRequest $request): bool => $request->body()->all() === ['title' => 'Product demo', 'tags' => [], 'custom_fields' => ['partner' => 'Globex']]);
});

it('Lakeview::liveStreams()->reserve() sends the field schema and the custom fields', function (): void {
    Saloon::fake([
        CreateLiveStreamRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'reserved']), 201),
    ]);

    $stream = Lakeview::liveStreams()->reserve(['title' => 'Launch keynote', 'field_schema_id' => 12, 'custom_fields' => CUSTOM_FIELDS]);

    expect($stream->customFields)->toBe(CUSTOM_FIELDS)
        ->and($stream->fieldSchemaId)->toBe(12);

    Saloon::assertSent(fn (CreateLiveStreamRequest $request): bool => $request->body()->all() === ['title' => 'Launch keynote', 'field_schema_id' => 12, 'custom_fields' => CUSTOM_FIELDS]);
});

it('Lakeview::liveStreams()->updateCustomFields() sends the custom fields that replace the current ones', function (): void {
    Saloon::fake([
        UpdateLiveStreamCustomFieldsRequest::class => MockResponse::make(liveStreamEnvelope(['custom_fields' => ['partner' => 'Globex'], 'field_schema_id' => 14]), 200),
    ]);

    $stream = Lakeview::liveStreams()->updateCustomFields('ls-1', ['field_schema_id' => 14, 'custom_fields' => ['partner' => 'Globex']]);

    expect($stream->customFields)->toBe(['partner' => 'Globex'])
        ->and($stream->fieldSchemaId)->toBe(14);

    Saloon::assertSent(fn (UpdateLiveStreamCustomFieldsRequest $request, Response $response): bool => $response->getPendingRequest()->getMethod() === Method::PUT
        && $response->getPendingRequest()->getUrl() === 'https://withlakeview.com/api/v1/live-streams/ls-1/custom-fields'
        && $request->body()->all() === ['field_schema_id' => 14, 'custom_fields' => ['partner' => 'Globex']]);
});

it('Lakeview::liveStreams()->meeting() sends the field schema and the custom fields', function (): void {
    Saloon::fake([
        CreateMeetingBridgeRequest::class => MockResponse::make(liveStreamEnvelope(['status' => 'reserved']), 201),
    ]);

    $payload = [
        'title' => 'Standup',
        'meeting_url' => 'https://zoom.us/j/123',
        'layout' => 'gallery',
        'start' => 'now',
        'in_english' => true,
        'field_schema_id' => 12,
        'custom_fields' => CUSTOM_FIELDS,
    ];

    $stream = Lakeview::liveStreams()->meeting($payload);

    expect($stream->customFields)->toBe(CUSTOM_FIELDS);

    Saloon::assertSent(fn (CreateMeetingBridgeRequest $request): bool => $request->body()->all() === $payload);
});
