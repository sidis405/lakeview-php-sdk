<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Upload;

use Closure;
use GuzzleHttp\Psr7\LimitStream;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use Lakeview\Sdk\Data\UploadPlan;
use Lakeview\Sdk\Data\UploadProgress;
use Lakeview\Sdk\Http\StoragePutException;
use Lakeview\Sdk\Http\StoragePutSender;
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\Sleeper;
use RuntimeException;
use Throwable;

/**
 * Drives the part-by-part transfer of a multipart upload.
 *
 * For each presigned part it opens a windowed stream over just that part's byte
 * range and PUTs it via the {@see StoragePutSender}, never loading the whole
 * file into memory. Only transient PUT failures (transport faults, timeouts,
 * 5xx, 408, 429) are retried with capped exponential backoff; a permanent 4xx
 * fails fast. After each completed part it reports byte-level progress, and a
 * progress callback returning `false` pauses the run after the current part.
 */
class MultipartUploader
{
    private readonly Sleeper $sleeper;

    /**
     * @param  StoragePutSender  $sender  The storage PUT seam.
     * @param  int  $maxPartAttempts  Total attempts per part before surfacing the failure.
     * @param  int  $retryBaseMs  Base backoff in milliseconds, doubled each attempt.
     * @param  int  $maxBackoffMs  Ceiling on a single backoff wait, so the doubling never runs away.
     * @param  Sleeper|null  $sleeper  The sleep seam. Defaults to a real wall-clock pause; a test substitutes a recorder.
     */
    public function __construct(
        private readonly StoragePutSender $sender,
        private readonly int $maxPartAttempts = 3,
        private readonly int $retryBaseMs = 100,
        private readonly int $maxBackoffMs = 30_000,
        ?Sleeper $sleeper = null,
    ) {
        $this->sleeper = $sleeper ?? new RealSleeper;
    }

    /**
     * The size of a local file about to be uploaded. A missing or empty file is
     * refused here, before a session is created that could never be finalized.
     *
     * @throws InvalidArgumentException When the file is missing, unreadable, or empty.
     */
    public static function fileSize(string $filePath): int
    {
        $fileSize = filesize($filePath);

        if ($fileSize === false || $fileSize === 0) {
            throw new InvalidArgumentException(
                "Cannot read '{$filePath}': the file is missing, unreadable, or empty."
            );
        }

        return $fileSize;
    }

    /**
     * Upload every part in `$plan->presignedUrls`, ascending by part number, and
     * return the full manifest (already-stored parts merged with newly uploaded
     * ones, sorted by part number).
     *
     * @param  Closure|null  $onProgress  Called with an {@see UploadProgress} after each part; return false to pause.
     * @param  list<array{part_number: int, etag: string}>  $alreadyDone  Parts already stored (counted toward progress, never re-uploaded).
     */
    public function uploadParts(
        string $filePath,
        UploadPlan $plan,
        ?Closure $onProgress = null,
        array $alreadyDone = [],
    ): UploadOutcome {
        $fileSize = filesize($filePath);

        if ($fileSize === false) {
            throw new RuntimeException("Cannot read '{$filePath}' to upload its parts.");
        }

        $partSize = $plan->partSize;

        $bytesUploaded = 0;
        foreach ($alreadyDone as $part) {
            $bytesUploaded += $this->partLength($part['part_number'], $partSize, $fileSize);
        }
        $partsCompleted = count($alreadyDone);

        $uploaded = [];

        foreach ($plan->presignedUrls as $part) {
            $partNumber = $part['part_number'];
            $offset = ($partNumber - 1) * $partSize;
            $length = $this->partLength($partNumber, $partSize, $fileSize);

            // The file shrank between create and PUT, or the plan asks for a part
            // past EOF: refuse rather than PUT a truncated or zero-length body.
            if ($offset >= $fileSize || $length <= 0) {
                throw new RuntimeException(
                    "Part {$partNumber} is out of range for '{$filePath}': offset {$offset}, length {$length}, file size {$fileSize}. The file likely changed after the upload session was created."
                );
            }

            $etag = $this->putWithRetry($part['url'], $filePath, $offset, $length);

            $uploaded[] = ['part_number' => $partNumber, 'etag' => $etag];
            $bytesUploaded += $length;
            $partsCompleted++;

            if ($onProgress !== null) {
                $continue = $onProgress(new UploadProgress(
                    bytesUploaded: $bytesUploaded,
                    totalBytes: $fileSize,
                    partsCompleted: $partsCompleted,
                    totalParts: $plan->totalParts,
                ));

                if ($continue === false) {
                    return new UploadOutcome(
                        parts: $this->mergeManifest($alreadyDone, $uploaded),
                        paused: true,
                    );
                }
            }
        }

        return new UploadOutcome(
            parts: $this->mergeManifest($alreadyDone, $uploaded),
            paused: false,
        );
    }

    /**
     * PUT a single part's byte window, retrying only transient failures with
     * capped exponential backoff. A permanent failure (e.g. an expired presigned
     * URL → 403) is rethrown immediately rather than wasting every attempt. A
     * fresh stream is opened for each attempt so a failed (partially consumed)
     * read never poisons the retry.
     */
    private function putWithRetry(string $url, string $filePath, int $offset, int $length): string
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                $body = new LimitStream(
                    Utils::streamFor(Utils::tryFopen($filePath, 'rb')),
                    $length,
                    $offset,
                );

                return $this->sender->upload($url, $body, $length);
            } catch (Throwable $exception) {
                if ($attempt >= $this->maxPartAttempts || ! $this->isRetryable($exception)) {
                    throw $exception;
                }

                $this->sleeper->sleep($this->backoffMs($attempt));
            }
        }
    }

    /**
     * Whether a failed PUT is worth retrying. Only a {@see StoragePutException}
     * flagged transient (transport fault, timeout, 5xx, 408, 429) qualifies; any
     * other throwable is an unexpected error and fails fast.
     */
    private function isRetryable(Throwable $exception): bool
    {
        return $exception instanceof StoragePutException && $exception->isRetryable();
    }

    /**
     * The backoff for an attempt: base doubled each attempt, capped so the wait
     * never runs away on a long-failing part.
     */
    private function backoffMs(int $attempt): int
    {
        return (int) min($this->retryBaseMs * (2 ** ($attempt - 1)), $this->maxBackoffMs);
    }

    /**
     * The byte length of a part: a full part, or the file's remainder for the last.
     */
    private function partLength(int $partNumber, int $partSize, int $fileSize): int
    {
        $offset = ($partNumber - 1) * $partSize;

        return max(0, min($partSize, $fileSize - $offset));
    }

    /**
     * @param  list<array{part_number: int, etag: string}>  $alreadyDone
     * @param  list<array{part_number: int, etag: string}>  $uploaded
     * @return list<array{part_number: int, etag: string}>
     */
    private function mergeManifest(array $alreadyDone, array $uploaded): array
    {
        $merged = [...$alreadyDone, ...$uploaded];

        usort($merged, static fn (array $a, array $b): int => $a['part_number'] <=> $b['part_number']);

        return array_values($merged);
    }
}
