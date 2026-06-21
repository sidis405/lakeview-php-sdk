<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Upload;

use Closure;
use GuzzleHttp\Psr7\LimitStream;
use GuzzleHttp\Psr7\Utils;
use Lakeview\Sdk\Data\UploadPlan;
use Lakeview\Sdk\Data\UploadProgress;
use Lakeview\Sdk\Http\StoragePutSender;
use Throwable;

/**
 * Drives the part-by-part transfer of a multipart upload.
 *
 * For each presigned part it opens a windowed stream over just that part's byte
 * range and PUTs it via the {@see StoragePutSender}, never loading the whole
 * file into memory. Transient PUT failures are retried with exponential
 * backoff. After each completed part it reports byte-level progress, and a
 * progress callback returning `false` pauses the run after the current part.
 */
class MultipartUploader
{
    private readonly Closure $sleeper;

    /**
     * @param  StoragePutSender  $sender  The storage PUT seam.
     * @param  int  $maxPartAttempts  Total attempts per part before surfacing the failure.
     * @param  int  $retryBaseMs  Base backoff in milliseconds, doubled each attempt.
     * @param  Closure|null  $sleeper  Injectable sleep, `fn (int $ms): void`. Defaults to usleep so tests can no-op it.
     */
    public function __construct(
        private readonly StoragePutSender $sender,
        private readonly int $maxPartAttempts = 3,
        private readonly int $retryBaseMs = 100,
        ?Closure $sleeper = null,
    ) {
        $this->sleeper = $sleeper ?? static function (int $ms): void {
            usleep($ms * 1000);
        };
    }

    /**
     * Upload every part in `$plan->presignedUrls`, ascending by part number, and
     * return the full manifest (already-stored parts merged with newly uploaded
     * ones, sorted by part number).
     *
     * @param  Closure|null  $onProgress  Called with an {@see UploadProgress} after each part; return false to pause.
     * @param  list<array{part_number: int, etag: string}>  $alreadyDone  Parts already stored (counted toward progress, never re-uploaded).
     * @return array{parts: list<array{part_number: int, etag: string}>, paused: bool}
     */
    public function uploadParts(
        string $filePath,
        UploadPlan $plan,
        ?Closure $onProgress = null,
        array $alreadyDone = [],
    ): array {
        $fileSize = (int) filesize($filePath);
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
                    return [
                        'parts' => $this->mergeManifest($alreadyDone, $uploaded),
                        'paused' => true,
                    ];
                }
            }
        }

        return [
            'parts' => $this->mergeManifest($alreadyDone, $uploaded),
            'paused' => false,
        ];
    }

    /**
     * PUT a single part's byte window, retrying transient failures with
     * exponential backoff. A fresh stream is opened for each attempt so a failed
     * (partially consumed) read never poisons the retry.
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
                if ($attempt >= $this->maxPartAttempts) {
                    throw $exception;
                }

                ($this->sleeper)($this->retryBaseMs * (2 ** ($attempt - 1)));
            }
        }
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
