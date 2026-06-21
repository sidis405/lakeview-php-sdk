<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Data\CostMeterData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\Uploads\CreateUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\FinalizeUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\PreviewUploadSessionRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

it('previews the storage cost of an upload as a dry-run, parsing meta.cost without mutating', function (): void {
    config()->set('lakeview-sdk.base_url', 'https://example.test/api/v1');
    app()->forgetInstance(Lakeview::class);

    // The server answers a dry-run with a meta-only JSON:API document: the cost
    // envelope rides `meta.cost` and there is no `data` resource.
    $mock = Saloon::fake([
        PreviewUploadSessionRequest::class => MockResponse::make([
            'meta' => [
                'dry_run' => true,
                'cost' => [
                    'meters' => [
                        ['meter' => 'storage.bytes', 'estimated_quantity' => 10, 'unit' => 'byte'],
                    ],
                    'would_incur_overage' => false,
                    'verdict' => 'allow',
                    'reason' => null,
                    'estimated_cost' => null,
                    'actual_cost' => null,
                ],
            ],
        ], 200),
    ]);

    $path = sys_get_temp_dir().'/lkv-preview-'.bin2hex(random_bytes(6)).'.mp4';
    file_put_contents($path, '0123456789');
    register_shutdown_function(static fn () => @unlink($path));

    $cost = Lakeview::uploads()->preview($path);

    // The envelope is projected onto a flat DTO, never the raw meta wrapper.
    expect($cost)->toBeInstanceOf(CostEnvelopeData::class)
        ->and($cost->verdict)->toBe('allow')
        ->and($cost->wouldIncurOverage)->toBeFalse()
        ->and($cost->reason)->toBeNull()
        ->and($cost->estimatedCost)->toBeNull()
        ->and($cost->actualCost)->toBeNull()
        ->and($cost->meters)->toHaveCount(1)
        ->and($cost->meters[0])->toBeInstanceOf(CostMeterData::class)
        ->and($cost->meters[0]->meter)->toBe('storage.bytes')
        ->and($cost->meters[0]->estimatedQuantity)->toBe(10)
        ->and($cost->meters[0]->unit)->toBe('byte');

    // The preview rides the same create body, in dry-run mode.
    $pending = $mock->getLastPendingRequest();
    expect($pending->headers()->get('Prefer'))->toBe('dry-run')
        ->and($pending->body()->all())->toMatchArray([
            'file_name' => basename($path),
            'file_size' => 10,
            'content_type' => 'video/mp4',
        ]);

    // No mutation: the create/finalize writes never fire.
    Saloon::assertSent(PreviewUploadSessionRequest::class);
    Saloon::assertNotSent(CreateUploadSessionRequest::class);
    Saloon::assertNotSent(FinalizeUploadSessionRequest::class);
});

it('projects a deny verdict with an overage and a reason, the case the preview exists for', function (): void {
    config()->set('lakeview-sdk.base_url', 'https://example.test/api/v1');
    app()->forgetInstance(Lakeview::class);

    // A dry-run that would be refused still returns HTTP 200 with the envelope:
    // the caller reads the deny verdict rather than catching an exception. This
    // exercises the (bool) overage cast, the non-null reason branch, and the
    // estimated_cost passthrough that the allow path leaves null.
    Saloon::fake([
        PreviewUploadSessionRequest::class => MockResponse::make([
            'meta' => [
                'dry_run' => true,
                'cost' => [
                    'meters' => [
                        ['meter' => 'storage.bytes', 'estimated_quantity' => 10, 'unit' => 'byte'],
                    ],
                    'would_incur_overage' => true,
                    'verdict' => 'deny',
                    'reason' => 'storage_quota_exceeded',
                    'estimated_cost' => 1234,
                    'actual_cost' => null,
                ],
            ],
        ], 200),
    ]);

    $path = sys_get_temp_dir().'/lkv-preview-'.bin2hex(random_bytes(6)).'.mp4';
    file_put_contents($path, '0123456789');
    register_shutdown_function(static fn () => @unlink($path));

    $cost = Lakeview::uploads()->preview($path);

    expect($cost)->toBeInstanceOf(CostEnvelopeData::class)
        ->and($cost->verdict)->toBe('deny')
        ->and($cost->wouldIncurOverage)->toBeTrue()
        ->and($cost->reason)->toBe('storage_quota_exceeded')
        ->and($cost->estimatedCost)->toBe(1234)
        ->and($cost->actualCost)->toBeNull();

    Saloon::assertNotSent(CreateUploadSessionRequest::class);
});

it('fails loud when a dry-run 200 carries no cost envelope', function (): void {
    config()->set('lakeview-sdk.base_url', 'https://example.test/api/v1');
    app()->forgetInstance(Lakeview::class);

    // A verdict-less meta is not a cost-bearing response; the SDK refuses to
    // project an envelope that claims a spend it never measured.
    Saloon::fake([
        PreviewUploadSessionRequest::class => MockResponse::make([
            'meta' => ['dry_run' => true],
        ], 200),
    ]);

    $path = sys_get_temp_dir().'/lkv-preview-'.bin2hex(random_bytes(6)).'.mp4';
    file_put_contents($path, '0123456789');
    register_shutdown_function(static fn () => @unlink($path));

    expect(fn () => Lakeview::uploads()->preview($path))
        ->toThrow(InvalidArgumentException::class);
});
