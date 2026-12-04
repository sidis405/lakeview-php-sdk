<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\CreatedByData;
use Lakeview\Sdk\Data\FolderData;
use Lakeview\Sdk\Data\FolderShareLinkData;
use Lakeview\Sdk\Data\ImportData;
use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\PublicLinkData;
use Lakeview\Sdk\Data\TagData;
use Lakeview\Sdk\Data\UploadSessionData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Data\WatchLinkData;

dataset('teamOwnedDtos', [
    'VideoData' => [fn (): VideoData => VideoData::fromJsonApi(videoEnvelope()['data'])],
    'FolderData' => [fn (): FolderData => FolderData::fromJsonApi(folderResource())],
    'UploadSessionData' => [fn (): UploadSessionData => UploadSessionData::fromJsonApi(uploadSessionResource())],
    'LiveStreamData' => [fn (): LiveStreamData => LiveStreamData::fromJsonApi(liveStreamResource())],
    'ImportData' => [fn (): ImportData => ImportData::fromJsonApi(importEnvelope('running', ['total' => 1, 'landed' => 0, 'failed' => 0, 'skipped' => 0])['data'])],
    'WatchLinkData' => [fn (): WatchLinkData => WatchLinkData::fromJsonApi(watchLinkResource())],
    'PublicLinkData' => [fn (): PublicLinkData => PublicLinkData::fromJsonApi(publicLinkResource())],
    'FolderShareLinkData' => [fn (): FolderShareLinkData => FolderShareLinkData::fromJsonApi(folderShareLinkResource())],
    'TagData' => [fn (): TagData => TagData::fromJsonApi(tagsEnvelope()['data'][0])],
    'OperationData of an export' => [fn (): OperationData => OperationData::fromJsonApi(exportPollEnvelope('running')['data'])],
]);

it('hydrates the team and the maker from the response', function (Closure $hydrate): void {
    $dto = $hydrate();

    expect($dto->teamId)->toBe(42)
        ->and($dto->createdBy)->toBeInstanceOf(CreatedByData::class)
        ->and($dto->createdBy->type)->toBe('api_key')
        ->and($dto->createdBy->id)->toBe(7)
        ->and($dto->toArray()['createdBy'])->toBe(['type' => 'api_key', 'id' => 7]);
})->with('teamOwnedDtos');

it('leaves createdBy null once the maker has been deleted', function (): void {
    $video = VideoData::fromJsonApi(videoEnvelope(['created_by' => null])['data']);

    expect($video->teamId)->toBe(42)
        ->and($video->createdBy)->toBeNull();
});
