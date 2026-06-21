<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\LimitStream;
use Lakeview\Sdk\Data\UploadPlan;
use Lakeview\Sdk\Data\UploadProgress;
use Lakeview\Sdk\Data\UploadResult;
use Lakeview\Sdk\Data\UploadSessionData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Http\GuzzleStoragePutSender;
use Lakeview\Sdk\Http\StoragePutException;
use Lakeview\Sdk\Http\StoragePutSender;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Requests\Uploads\CancelUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\CreateUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\FinalizeUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\GetUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\ResumeUploadSessionRequest;
use Lakeview\Sdk\Resources\UploadsResource;
use Lakeview\Sdk\Upload\MultipartUploader;
use Psr\Http\Message\StreamInterface;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

// ---------------------------------------------------------------------------
// Test doubles & fixtures
// ---------------------------------------------------------------------------

/**
 * An in-memory StoragePutSender standing in for object storage. It records each
 * successful PUT (URL, declared length, the bytes it actually received, and the
 * stream type) and can be scripted to throw a configured number of times per
 * URL so retry behavior is observable. It throws the same {@see StoragePutException}
 * the real sender raises, carrying `$failureStatus` so the uploader's retry
 * classification (transient vs. fail-fast) is exercised faithfully. The synthetic
 * ETag is sequential, which — because parts upload in order and only successful
 * PUTs are recorded — matches part order.
 */
class FakeStoragePutSender implements StoragePutSender
{
    /** @var list<array{url: string, contentLength: int, content: string, streamClass: class-string, streamSize: int|null}> */
    public array $calls = [];

    public int $attempts = 0;

    /**
     * @param  array<string, int>  $failuresByUrl  Remaining failures to throw, keyed by URL.
     * @param  int|null  $failureStatus  HTTP status carried by each thrown failure: 5xx/408/429/null is transient (retried), other 4xx fails fast.
     */
    public function __construct(
        private array $failuresByUrl = [],
        private readonly ?int $failureStatus = 503,
    ) {}

    public function upload(string $url, StreamInterface $body, int $contentLength): string
    {
        $this->attempts++;

        if (($this->failuresByUrl[$url] ?? 0) > 0) {
            $this->failuresByUrl[$url]--;

            throw new StoragePutException('scripted storage failure', status: $this->failureStatus);
        }

        $this->calls[] = [
            'url' => $url,
            'contentLength' => $contentLength,
            'content' => (string) $body,
            'streamClass' => $body::class,
            'streamSize' => $body->getSize(),
        ];

        return 'put-etag-'.count($this->calls);
    }
}

/**
 * Build a resource wired with a fake sender and a no-op sleeper, so retry tests
 * never actually sleep.
 */
function uploadsResourceWith(FakeStoragePutSender $sender, int $maxPartAttempts = 3): UploadsResource
{
    $connector = new LakeviewConnector('https://example.test/api/v1', 'tok');

    $uploader = new MultipartUploader(
        sender: $sender,
        maxPartAttempts: $maxPartAttempts,
        retryBaseMs: 1,
        sleeper: static fn (int $ms) => null,
    );

    return new UploadsResource($connector, $sender, $uploader);
}

/**
 * A 10-byte temp file split into 3 parts at part_size 4 → 4 / 4 / 2 bytes.
 */
function tempUploadFile(string $content = '0123456789', string $suffix = '.mp4'): string
{
    $path = sys_get_temp_dir().'/lkv-upload-'.bin2hex(random_bytes(6)).$suffix;
    file_put_contents($path, $content);
    register_shutdown_function(static fn () => @unlink($path));

    return $path;
}

/**
 * A single JSON:API upload-session resource object (no `data` wrapper).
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
 * A create/resume envelope: `data` plus the `meta` carrying part_size, the
 * presigned URLs for `$presignedPartNumbers`, and any `$completedParts`.
 *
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

/**
 * @return array<string, mixed>
 */
function finalizedVideoEnvelope(): array
{
    return [
        'data' => [
            'id' => 'vid-1',
            'type' => 'videos',
            'attributes' => [
                'source_fetch_in_progress' => false,
                'title' => 'clip.mp4',
                'status' => 'queued',
                'created_at' => '2025-01-01T00:00:00Z',
                'updated_at' => '2025-01-01T00:00:00Z',
            ],
        ],
    ];
}

// ---------------------------------------------------------------------------
// Happy path — file in, finalize reached, Video out
// ---------------------------------------------------------------------------

it('runs the full multipart flow from a file path and returns the created Video', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    $result = uploadsResourceWith(new FakeStoragePutSender)->start(tempUploadFile());

    expect($result)->toBeInstanceOf(UploadResult::class)
        ->and($result->isComplete())->toBeTrue()
        ->and($result->paused)->toBeFalse()
        ->and($result->video)->toBeInstanceOf(VideoData::class)
        ->and($result->video->id)->toBe('vid-1')
        ->and($result->session)->toBeInstanceOf(UploadSessionData::class)
        ->and($result->session->id)->toBe('u-1');

    Saloon::assertSent(CreateUploadSessionRequest::class);
    Saloon::assertSent(FinalizeUploadSessionRequest::class);
});

it('derives the create payload (file_name, file_size, content_type) from the file path', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    $file = tempUploadFile('0123456789', '.mp4');
    uploadsResourceWith(new FakeStoragePutSender)->start($file);

    Saloon::assertSent(function ($request) use ($file): bool {
        if (! $request instanceof CreateUploadSessionRequest) {
            return false;
        }

        $body = $request->body()->all();

        expect($body['file_name'])->toBe(basename($file))
            ->and($body['file_size'])->toBe(10)
            ->and($body['content_type'])->toBe('video/mp4');

        return true;
    });
});

it('throws when the content type cannot be derived and no override is given', function (): void {
    $resource = uploadsResourceWith(new FakeStoragePutSender);

    $resource->start(tempUploadFile('0123456789', '.bin'));
})->throws(InvalidArgumentException::class);

// ---------------------------------------------------------------------------
// Split boundaries — one PUT per part, windowed bytes
// ---------------------------------------------------------------------------

it('splits the file into one PUT per part with the correct byte windows', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    $sender = new FakeStoragePutSender;
    uploadsResourceWith($sender)->start(tempUploadFile('0123456789'));

    expect($sender->calls)->toHaveCount(3);

    // Full parts then the remainder: 4 / 4 / 2.
    expect(array_column($sender->calls, 'contentLength'))->toBe([4, 4, 2]);

    // Each part carries exactly its slice of the file.
    expect($sender->calls[0]['content'])->toBe('0123')
        ->and($sender->calls[1]['content'])->toBe('4567')
        ->and($sender->calls[2]['content'])->toBe('89');
});

it('reads part_size from the server meta rather than hardcoding it', function (): void {
    // part_size 7 over a 10-byte file → 2 parts of 7 / 3.
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(
            uploadPlanEnvelope([1, 2], partSize: 7, totalParts: 2),
            201,
        ),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    $sender = new FakeStoragePutSender;
    uploadsResourceWith($sender)->start(tempUploadFile('0123456789'));

    expect(array_column($sender->calls, 'contentLength'))->toBe([7, 3])
        ->and($sender->calls[0]['content'])->toBe('0123456')
        ->and($sender->calls[1]['content'])->toBe('789');
});

// ---------------------------------------------------------------------------
// ETag order / finalize manifest
// ---------------------------------------------------------------------------

it('finalizes with an ascending, complete part manifest and the required source_metadata key', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    uploadsResourceWith(new FakeStoragePutSender)->start(tempUploadFile());

    Saloon::assertSent(function ($request): bool {
        if (! $request instanceof FinalizeUploadSessionRequest) {
            return false;
        }

        $body = $request->body()->all();

        expect(array_column($body['parts'], 'part_number'))->toBe([1, 2, 3])
            ->and($body['parts'][0]['etag'])->toBe('put-etag-1')
            ->and($body['parts'][1]['etag'])->toBe('put-etag-2')
            ->and($body['parts'][2]['etag'])->toBe('put-etag-3')
            ->and($body)->toHaveKey('source_metadata')
            ->and($body['source_metadata'])->toHaveKey('duration_seconds');

        return true;
    });
});

it('merges caller source_metadata and folder_id into the finalize body', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    uploadsResourceWith(new FakeStoragePutSender)->start(
        tempUploadFile(),
        sourceMetadata: ['duration_seconds' => 12, 'probe_metadata' => ['codec' => 'h264']],
        folderId: 99,
    );

    Saloon::assertSent(function ($request): bool {
        if (! $request instanceof FinalizeUploadSessionRequest) {
            return false;
        }

        $body = $request->body()->all();

        expect($body['source_metadata']['duration_seconds'])->toBe(12)
            ->and($body['source_metadata']['resolution_width'])->toBeNull()
            ->and($body['source_metadata']['probe_metadata'])->toBe(['codec' => 'h264'])
            ->and($body['folder_id'])->toBe(99);

        return true;
    });
});

// ---------------------------------------------------------------------------
// Resume — upload only the missing parts
// ---------------------------------------------------------------------------

it('resumes by uploading only the missing parts and finalizes the full manifest', function (): void {
    Saloon::fake([
        ResumeUploadSessionRequest::class => MockResponse::make(
            uploadPlanEnvelope(
                presignedPartNumbers: [3],
                completedParts: [
                    ['part_number' => 1, 'etag' => 'srv-etag-1'],
                    ['part_number' => 2, 'etag' => 'srv-etag-2'],
                ],
            ),
            200,
        ),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    $sender = new FakeStoragePutSender;
    $result = uploadsResourceWith($sender)->resume('u-1', tempUploadFile());

    // Only the missing part 3 is PUT.
    expect($sender->calls)->toHaveCount(1)
        ->and($sender->calls[0]['contentLength'])->toBe(2)
        ->and($sender->calls[0]['content'])->toBe('89')
        ->and($result->isComplete())->toBeTrue();

    // The finalize manifest carries all three parts, sorted, with the
    // server-supplied ETags for the already-stored parts.
    Saloon::assertSent(function ($request): bool {
        if (! $request instanceof FinalizeUploadSessionRequest) {
            return false;
        }

        $parts = $request->body()->all()['parts'];

        expect($parts)->toBe([
            ['part_number' => 1, 'etag' => 'srv-etag-1'],
            ['part_number' => 2, 'etag' => 'srv-etag-2'],
            ['part_number' => 3, 'etag' => 'put-etag-1'],
        ]);

        return true;
    });
});

// ---------------------------------------------------------------------------
// Progress callbacks — byte-level, monotonic, ends at file size
// ---------------------------------------------------------------------------

it('fires byte-level progress after each part, ending at the file size', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    /** @var list<UploadProgress> $events */
    $events = [];

    uploadsResourceWith(new FakeStoragePutSender)->start(
        tempUploadFile(),
        onProgress: function (UploadProgress $progress) use (&$events): void {
            $events[] = $progress;
        },
    );

    expect($events)->toHaveCount(3);

    expect(array_map(fn (UploadProgress $p) => $p->bytesUploaded, $events))->toBe([4, 8, 10]);
    expect(array_map(fn (UploadProgress $p) => $p->partsCompleted, $events))->toBe([1, 2, 3]);

    $last = $events[2];
    expect($last->bytesUploaded)->toBe($last->totalBytes)
        ->and($last->totalBytes)->toBe(10)
        ->and($last->totalParts)->toBe(3);
});

// ---------------------------------------------------------------------------
// Transient part retry with backoff
// ---------------------------------------------------------------------------

it('retries a transient part failure with backoff and ultimately completes', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    // Part 2 fails twice, succeeds on the 3rd attempt.
    $sender = new FakeStoragePutSender(['https://storage.test/uploads/u-1/parts/2' => 2]);

    $result = uploadsResourceWith($sender, maxPartAttempts: 3)->start(tempUploadFile());

    expect($result->isComplete())->toBeTrue()
        ->and($sender->calls)->toHaveCount(3)
        // 1 (part 1) + 3 (part 2, two failures + success) + 1 (part 3) = 5 attempts.
        ->and($sender->attempts)->toBe(5);
});

it('surfaces the failure when a part exhausts all retry attempts and never finalizes', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    // Part 1 always fails.
    $sender = new FakeStoragePutSender(['https://storage.test/uploads/u-1/parts/1' => 99]);

    expect(fn () => uploadsResourceWith($sender, maxPartAttempts: 3)->start(tempUploadFile()))
        ->toThrow(RuntimeException::class);

    // Exactly maxPartAttempts attempts on part 1, then it gives up before finalize.
    expect($sender->attempts)->toBe(3)
        ->and($sender->calls)->toBeEmpty();

    Saloon::assertNotSent(FinalizeUploadSessionRequest::class);
});

// ---------------------------------------------------------------------------
// Streaming — windowed stream over the file, never the whole thing in memory
// ---------------------------------------------------------------------------

it('hands the sender a windowed LimitStream sized to the part, not the whole file', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    $sender = new FakeStoragePutSender;
    uploadsResourceWith($sender)->start(tempUploadFile());

    foreach ($sender->calls as $call) {
        expect($call['streamClass'])->toBe(LimitStream::class)
            ->and($call['streamSize'])->toBe($call['contentLength']);
    }

    // The largest stream handed over is one part (4 bytes), never the 10-byte file.
    expect(max(array_column($sender->calls, 'streamSize')))->toBe(4);
});

// ---------------------------------------------------------------------------
// Pause / resume
// ---------------------------------------------------------------------------

it('pauses after the current part when the progress callback returns false, without finalizing', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    $sender = new FakeStoragePutSender;

    $result = uploadsResourceWith($sender)->start(
        tempUploadFile(),
        // Return false strictly after the first part.
        onProgress: static fn (UploadProgress $progress) => false,
    );

    expect($result->paused)->toBeTrue()
        ->and($result->isComplete())->toBeFalse()
        ->and($result->video)->toBeNull()
        // Only the first part was PUT before the pause.
        ->and($sender->calls)->toHaveCount(1);

    Saloon::assertNotSent(FinalizeUploadSessionRequest::class);
});

it('completes a previously paused upload via resume', function (): void {
    // Server has parts 1, 2 stored after the pause; part 3 remains.
    Saloon::fake([
        ResumeUploadSessionRequest::class => MockResponse::make(
            uploadPlanEnvelope(
                presignedPartNumbers: [3],
                completedParts: [
                    ['part_number' => 1, 'etag' => 'srv-etag-1'],
                    ['part_number' => 2, 'etag' => 'srv-etag-2'],
                ],
            ),
            200,
        ),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    $sender = new FakeStoragePutSender;
    $result = uploadsResourceWith($sender)->resume('u-1', tempUploadFile());

    expect($result->isComplete())->toBeTrue()
        ->and($result->video->id)->toBe('vid-1')
        ->and($sender->calls)->toHaveCount(1);
});

// ---------------------------------------------------------------------------
// Cancel / get
// ---------------------------------------------------------------------------

it('cancels a session and returns the cancelled UploadSessionData', function (): void {
    Saloon::fake([
        CancelUploadSessionRequest::class => MockResponse::make(
            ['data' => uploadSessionResource(['status' => 'cancelled'])],
            200,
        ),
    ]);

    $session = uploadsResourceWith(new FakeStoragePutSender)->cancel('u-1');

    expect($session)->toBeInstanceOf(UploadSessionData::class)
        ->and($session->id)->toBe('u-1')
        ->and($session->status)->toBe('cancelled');

    Saloon::assertSent(CancelUploadSessionRequest::class);
});

it('gets a session and returns the flat UploadSessionData', function (): void {
    Saloon::fake([
        GetUploadSessionRequest::class => MockResponse::make(['data' => uploadSessionResource()], 200),
    ]);

    $session = uploadsResourceWith(new FakeStoragePutSender)->get('u-1');

    expect($session)->toBeInstanceOf(UploadSessionData::class)
        ->and($session->id)->toBe('u-1')
        ->and($session->fileName)->toBe('clip.mp4')
        ->and($session->partSize)->toBe(4)
        ->and($session->totalParts)->toBe(3);

    Saloon::assertSent(GetUploadSessionRequest::class);
});

// ---------------------------------------------------------------------------
// Endpoint resolution
// ---------------------------------------------------------------------------

it('resolves the correct endpoints for the upload requests', function (): void {
    $connector = new LakeviewConnector('https://example.test/api/v1');

    expect($connector->createPendingRequest(new CreateUploadSessionRequest([]))->getUrl())
        ->toBe('https://example.test/api/v1/uploads');
    expect($connector->createPendingRequest(new GetUploadSessionRequest('u-1'))->getUrl())
        ->toBe('https://example.test/api/v1/uploads/u-1');
    expect($connector->createPendingRequest(new ResumeUploadSessionRequest('u-1'))->getUrl())
        ->toBe('https://example.test/api/v1/uploads/u-1/resume');
    expect($connector->createPendingRequest(new FinalizeUploadSessionRequest('u-1', []))->getUrl())
        ->toBe('https://example.test/api/v1/uploads/u-1/finalize');
    expect($connector->createPendingRequest(new CancelUploadSessionRequest('u-1'))->getUrl())
        ->toBe('https://example.test/api/v1/uploads/u-1/cancel');
});

// ---------------------------------------------------------------------------
// DTO projection guards
// ---------------------------------------------------------------------------

it('projects the create/resume meta into an UploadPlan without leaking the envelope', function (): void {
    $plan = UploadPlan::fromResponse(
        uploadSessionResource(),
        [
            'part_size' => 4,
            'total_parts' => 3,
            'presigned_urls' => [['part_number' => 1, 'url' => 'https://storage.test/p/1']],
            'completed_parts' => [['part_number' => 2, 'etag' => 'e2']],
        ],
    );

    expect($plan)->toBeInstanceOf(UploadPlan::class)
        ->and($plan->partSize)->toBe(4)
        ->and($plan->totalParts)->toBe(3)
        ->and($plan->presignedUrls)->toBe([['part_number' => 1, 'url' => 'https://storage.test/p/1']])
        ->and($plan->completedParts)->toBe([['part_number' => 2, 'etag' => 'e2']])
        ->and($plan->session)->toBeInstanceOf(UploadSessionData::class)
        ->and($plan->session->id)->toBe('u-1');
});

it('does not expose raw JSON:API envelope fields on UploadSessionData', function (): void {
    $session = UploadSessionData::fromJsonApi(uploadSessionResource());

    $keys = array_keys($session->toArray());

    expect($keys)->not->toContain('type')
        ->and($keys)->not->toContain('attributes')
        ->and($keys)->not->toContain('data');
});

// ---------------------------------------------------------------------------
// Retry classification — transient is retried, permanent fails fast
// ---------------------------------------------------------------------------

it('retries a transport fault (null HTTP status) and ultimately completes', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    // Part 2 suffers two connection-level faults (no status) then succeeds.
    $sender = new FakeStoragePutSender(
        ['https://storage.test/uploads/u-1/parts/2' => 2],
        failureStatus: null,
    );

    $result = uploadsResourceWith($sender, maxPartAttempts: 3)->start(tempUploadFile());

    expect($result->isComplete())->toBeTrue()
        ->and($sender->attempts)->toBe(5);
});

it('fails fast on a non-retryable 4xx without exhausting the retry attempts', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    // An expired presigned URL → 403 is permanent: one attempt, then give up.
    $sender = new FakeStoragePutSender(
        ['https://storage.test/uploads/u-1/parts/1' => 99],
        failureStatus: 403,
    );

    expect(fn () => uploadsResourceWith($sender, maxPartAttempts: 3)->start(tempUploadFile()))
        ->toThrow(StoragePutException::class);

    expect($sender->attempts)->toBe(1)
        ->and($sender->calls)->toBeEmpty();

    Saloon::assertNotSent(FinalizeUploadSessionRequest::class);
});

// ---------------------------------------------------------------------------
// Backoff schedule — capped exponential between part retries
// ---------------------------------------------------------------------------

it('waits a capped exponential backoff between part retries', function (): void {
    /** @var list<int> $delays */
    $delays = [];

    // Part 1 fails 4 times transiently, succeeding on the 5th attempt.
    $sender = new FakeStoragePutSender(['https://storage.test/uploads/u-1/parts/1' => 4]);

    $uploader = new MultipartUploader(
        sender: $sender,
        maxPartAttempts: 5,
        retryBaseMs: 10,
        maxBackoffMs: 50,
        sleeper: function (int $ms) use (&$delays): void {
            $delays[] = $ms;
        },
    );

    $plan = UploadPlan::fromResponse(uploadSessionResource(), [
        'part_size' => 4,
        'total_parts' => 3,
        'presigned_urls' => [['part_number' => 1, 'url' => 'https://storage.test/uploads/u-1/parts/1']],
        'completed_parts' => [],
    ]);

    $uploader->uploadParts(tempUploadFile(), $plan);

    // base 10 doubled each attempt: 10, 20, 40, then 80 capped to the 50 ceiling.
    expect($delays)->toBe([10, 20, 40, 50]);
});

// ---------------------------------------------------------------------------
// Fail-loud projection — malformed create/resume responses throw
// ---------------------------------------------------------------------------

it('throws when the upload plan response is missing the data object', function (): void {
    expect(fn () => UploadPlan::fromResponse([], ['part_size' => 4, 'total_parts' => 3]))
        ->toThrow(InvalidArgumentException::class);
});

it('throws when the upload plan meta carries a zero part_size', function (): void {
    expect(fn () => UploadPlan::fromResponse(uploadSessionResource(), ['part_size' => 0, 'total_parts' => 3]))
        ->toThrow(InvalidArgumentException::class);
});

it('throws when a create response omits the meta part_size, rather than planning a zero-size upload', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make([
            'data' => uploadSessionResource(),
            'meta' => ['total_parts' => 3],
        ], 201),
    ]);

    expect(fn () => uploadsResourceWith(new FakeStoragePutSender)->start(tempUploadFile()))
        ->toThrow(InvalidArgumentException::class);

    Saloon::assertNotSent(FinalizeUploadSessionRequest::class);
});

// ---------------------------------------------------------------------------
// File-window guards — empty file, file shorter than the plan
// ---------------------------------------------------------------------------

it('throws when starting an upload for an empty file', function (): void {
    expect(fn () => uploadsResourceWith(new FakeStoragePutSender)->start(tempUploadFile('')))
        ->toThrow(InvalidArgumentException::class);
});

it('throws when the plan asks for a part past the end of the file', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    // The file holds only 4 bytes but the plan (part_size 4, total_parts 3)
    // expects 12 — part 2 starts at EOF and must be refused, not truncated.
    expect(fn () => uploadsResourceWith(new FakeStoragePutSender)->start(tempUploadFile('0123')))
        ->toThrow(RuntimeException::class);

    Saloon::assertNotSent(FinalizeUploadSessionRequest::class);
});

// ---------------------------------------------------------------------------
// contentType override
// ---------------------------------------------------------------------------

it('uses an explicit contentType override instead of guessing from the extension', function (): void {
    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    // .bin is unguessable; the override carries the type so create still succeeds.
    uploadsResourceWith(new FakeStoragePutSender)->start(
        tempUploadFile('0123456789', '.bin'),
        contentType: 'video/mp4',
    );

    Saloon::assertSent(function ($request): bool {
        if (! $request instanceof CreateUploadSessionRequest) {
            return false;
        }

        expect($request->body()->all()['content_type'])->toBe('video/mp4');

        return true;
    });
});

// ---------------------------------------------------------------------------
// Resume — progress offset & pause
// ---------------------------------------------------------------------------

it('reports resume progress that includes the already-stored bytes', function (): void {
    Saloon::fake([
        ResumeUploadSessionRequest::class => MockResponse::make(
            uploadPlanEnvelope(
                presignedPartNumbers: [3],
                completedParts: [
                    ['part_number' => 1, 'etag' => 'srv-etag-1'],
                    ['part_number' => 2, 'etag' => 'srv-etag-2'],
                ],
            ),
            200,
        ),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    /** @var list<UploadProgress> $events */
    $events = [];

    uploadsResourceWith(new FakeStoragePutSender)->resume(
        'u-1',
        tempUploadFile(),
        onProgress: function (UploadProgress $progress) use (&$events): void {
            $events[] = $progress;
        },
    );

    // One event, for part 3 — but the byte count already credits parts 1 and 2.
    expect($events)->toHaveCount(1);

    $event = $events[0];
    expect($event->bytesUploaded)->toBe(10)
        ->and($event->totalBytes)->toBe(10)
        ->and($event->partsCompleted)->toBe(3)
        ->and($event->totalParts)->toBe(3);
});

it('pauses during resume after the current part, without finalizing', function (): void {
    Saloon::fake([
        ResumeUploadSessionRequest::class => MockResponse::make(
            uploadPlanEnvelope(
                presignedPartNumbers: [2, 3],
                completedParts: [['part_number' => 1, 'etag' => 'srv-etag-1']],
            ),
            200,
        ),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    $sender = new FakeStoragePutSender;

    $result = uploadsResourceWith($sender)->resume(
        'u-1',
        tempUploadFile(),
        onProgress: static fn (UploadProgress $progress) => false,
    );

    expect($result->paused)->toBeTrue()
        ->and($result->isComplete())->toBeFalse()
        ->and($result->video)->toBeNull()
        // Only the first missing part (part 2) was PUT before the pause.
        ->and($sender->calls)->toHaveCount(1);

    Saloon::assertNotSent(FinalizeUploadSessionRequest::class);
});

// ---------------------------------------------------------------------------
// Wiring — service provider binding + facade entry point
// ---------------------------------------------------------------------------

it('binds GuzzleStoragePutSender as the StoragePutSender contract', function (): void {
    expect(app(StoragePutSender::class))->toBeInstanceOf(GuzzleStoragePutSender::class);
});

it('Lakeview::uploads() returns an UploadsResource that uses the bound sender', function (): void {
    config()->set('lakeview-sdk.base_url', 'https://example.test/api/v1');
    app()->forgetInstance(Lakeview::class);

    $sender = new FakeStoragePutSender;
    app()->instance(StoragePutSender::class, $sender);

    Saloon::fake([
        CreateUploadSessionRequest::class => MockResponse::make(uploadPlanEnvelope([1, 2, 3]), 201),
        FinalizeUploadSessionRequest::class => MockResponse::make(finalizedVideoEnvelope(), 201),
    ]);

    $result = Lakeview::uploads()->start(tempUploadFile());

    expect($result->isComplete())->toBeTrue()
        ->and($sender->calls)->toHaveCount(3);

    Saloon::assertSent(CreateUploadSessionRequest::class);
    Saloon::assertSent(FinalizeUploadSessionRequest::class);
});
