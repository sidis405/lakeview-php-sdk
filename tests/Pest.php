<?php

declare(strict_types=1);

use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Retry\Sleeper;
use Lakeview\Sdk\Tests\Support\OpenApiSpec;
use Lakeview\Sdk\Tests\TestCase;

uses(TestCase::class)->in('Feature');

function fakeConnector(?int $tries = null, ?int $retryInterval = null, ?Sleeper $sleeper = null): LakeviewConnector
{
    return new LakeviewConnector('https://example.test/api/v1', 'tok', $tries, $retryInterval, $sleeper);
}

/**
 * A 10-byte temp file split into 3 parts at part_size 4 → 4 / 4 / 2 bytes.
 */
function tempUploadFile(string $content = '0123456789', string $suffix = '.mp4'): string
{
    $path = sys_get_temp_dir().'/lkv-upload-'.bin2hex(random_bytes(6)).$suffix;
    file_put_contents($path, $content);
    register_shutdown_function(static fn (): bool => @unlink($path));

    return $path;
}

/**
 * A bare resource object, with no `data` wrapper.
 *
 * @return array<string, mixed>
 */
function uploadSessionResource(array $attrOverrides = []): array
{
    return [
        'id' => 'u-1',
        'type' => 'upload-sessions',
        'attributes' => array_merge([
            'file_name' => 'clip.mp4',
            'content_type' => 'video/mp4',
            'file_size' => 10,
            'part_size' => 4,
            'total_parts' => 3,
            'status' => 'pending',
            'video_id' => null,
            'created_at' => '2025-01-01T00:00:00Z',
            'updated_at' => '2025-01-01T00:00:00Z',
        ], $attrOverrides),
    ];
}

/**
 * @param  list<int>  $presignedPartNumbers
 * @param  list<array{part_number: int, etag: string}>  $completedParts
 * @return array<string, mixed>
 */
function uploadPlanEnvelope(array $presignedPartNumbers, array $completedParts = [], int $partSize = 4, int $totalParts = 3): array
{
    return [
        'data' => uploadSessionResource(),
        'meta' => [
            'part_size' => $partSize,
            'total_parts' => $totalParts,
            'presigned_urls' => array_map(static fn (int $n): array => [
                'part_number' => $n,
                'url' => "https://storage.test/uploads/u-1/parts/{$n}",
            ], $presignedPartNumbers),
            'completed_parts' => $completedParts,
        ],
    ];
}

expect()->extend('toMatchResponseSchema', function (string $method, string $path, int $status) {
    $result = OpenApiSpec::validateResponse($this->value, $method, $path, $status);

    expect($result->isValid())->toBeTrue(OpenApiSpec::explain($result));

    return $this;
});
