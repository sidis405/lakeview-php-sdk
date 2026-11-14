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

class MultipartUploader
{
    private readonly Sleeper $sleeper;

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
     * Refuses an empty file before a session is created that could never be finalized.
     *
     * @throws InvalidArgumentException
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
     * On resume the plan holds only the missing parts; `$alreadyDone` counts toward
     * progress and is merged into the manifest without being re-uploaded.
     *
     * @param  Closure|null  $onProgress  Return false to pause after the current part.
     * @param  list<array{part_number: int, etag: string}>  $alreadyDone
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

            // The file shrank after the session was created. Refuse rather than PUT a truncated body.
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

    /** A fresh stream per attempt, so a partly consumed body never poisons the retry. */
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

    private function isRetryable(Throwable $exception): bool
    {
        return $exception instanceof StoragePutException && $exception->isRetryable();
    }

    private function backoffMs(int $attempt): int
    {
        return (int) min($this->retryBaseMs * (2 ** ($attempt - 1)), $this->maxBackoffMs);
    }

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
