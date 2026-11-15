<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Upload;

use Closure;
use GuzzleHttp\Psr7\LimitStream;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use Lakeview\Sdk\Concerns\BacksOffExponentially;
use Lakeview\Sdk\Concerns\PausesWithJitter;
use Lakeview\Sdk\Data\UploadPlan;
use Lakeview\Sdk\Data\UploadProgress;
use Lakeview\Sdk\Http\PresignedStorage;
use Lakeview\Sdk\Http\StoragePutException;
use RuntimeException;
use SensitiveParameter;
use Throwable;

final class MultipartUploader
{
    use BacksOffExponentially;
    use PausesWithJitter;

    /**
     * Rejects a missing or empty file before any upload session exists, because a session
     * for an empty file could never be finalized.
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
     * On a resume, the plan has URLs only for the parts still missing. Its `completedParts`
     * count toward progress and go into the returned part list without being uploaded again.
     * Returns null when `$onProgress` paused the upload: there is no full part list to finalize yet.
     *
     * @param  Closure|null  $onProgress  Return false to pause after the current part.
     * @return ($onProgress is null ? list<array{part_number: int, etag: string}> : list<array{part_number: int, etag: string}>|null)
     */
    public function uploadParts(
        string $filePath,
        UploadPlan $plan,
        ?Closure $onProgress = null,
    ): ?array {
        $fileSize = filesize($filePath);

        if ($fileSize === false) {
            throw new RuntimeException("Cannot read '{$filePath}' to upload its parts.");
        }

        $partSize = $plan->partSize;

        $bytesUploaded = 0;
        foreach ($plan->completedParts as $part) {
            $bytesUploaded += $this->partLength($part['part_number'], $partSize, $fileSize);
        }
        $partsCompleted = count($plan->completedParts);

        $uploaded = [];

        foreach ($plan->presignedUrls as $part) {
            $partNumber = $part['part_number'];
            $offset = ($partNumber - 1) * $partSize;
            $length = $this->partLength($partNumber, $partSize, $fileSize);

            // The file has shrunk since the session was created. Throw rather than upload a short part.
            if ($offset >= $fileSize || $length <= 0) {
                throw new RuntimeException(
                    "Part {$partNumber} is out of range for '{$filePath}': offset {$offset}, length {$length}, file size {$fileSize}. The file likely changed after the upload session was created."
                );
            }

            $etag = $this->putWithRetry($part['url'], $filePath, $offset, $length);

            $uploaded[] = ['part_number' => $partNumber, 'etag' => $etag];
            $bytesUploaded += $length;
            $partsCompleted++;

            if ($onProgress instanceof Closure) {
                $continue = $onProgress(new UploadProgress(
                    bytesUploaded: $bytesUploaded,
                    totalBytes: $fileSize,
                    partsCompleted: $partsCompleted,
                    totalParts: $plan->totalParts,
                ));

                if ($continue === false) {
                    return null;
                }
            }
        }

        $parts = [...$plan->completedParts, ...$uploaded];

        usort($parts, static fn (array $a, array $b): int => $a['part_number'] <=> $b['part_number']);

        return $parts;
    }

    /** Opens a fresh stream for each attempt. A failed attempt may have read part of the body, and reusing it would send the retry short. */
    private function putWithRetry(#[SensitiveParameter] string $url, string $filePath, int $offset, int $length): string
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

                return PresignedStorage::put($url, $body, $length);
            } catch (Throwable $exception) {
                if ($attempt >= self::MAX_ATTEMPTS || ! $this->isRetryable($exception)) {
                    throw $exception;
                }

                $this->pause($this->backoffMs($attempt));
            }
        }
    }

    private function isRetryable(Throwable $exception): bool
    {
        return $exception instanceof StoragePutException && $exception->isRetryable();
    }

    private function partLength(int $partNumber, int $partSize, int $fileSize): int
    {
        $offset = ($partNumber - 1) * $partSize;

        return max(0, min($partSize, $fileSize - $offset));
    }
}
