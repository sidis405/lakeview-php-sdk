<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Upload;

use Closure;
use GuzzleHttp\Psr7\LimitStream;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use Lakeview\Sdk\Concerns\BacksOffExponentially;
use Lakeview\Sdk\Data\UploadPlan;
use Lakeview\Sdk\Data\UploadProgress;
use Lakeview\Sdk\Data\UploadSessionData;
use Lakeview\Sdk\Http\PresignedStorage;
use Lakeview\Sdk\Http\StoragePutException;
use SensitiveParameter;

final class MultipartUploader
{
    use BacksOffExponentially;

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
     * The part size and count come from the plan's session.
     *
     * @param  Closure|null  $onProgress  Return false to pause after the current part.
     * @return ($onProgress is null ? list<array{part_number: int, etag: string}> : list<array{part_number: int, etag: string}>|null)
     *
     * @throws InvalidArgumentException When the file is missing, empty, or not the size the session was started for.
     * @throws StoragePutException
     */
    public function uploadParts(
        string $filePath,
        UploadPlan $plan,
        ?Closure $onProgress = null,
    ): ?array {
        $session = $plan->session;
        $fileSize = $this->sizeMatching($filePath, $session);
        $partSize = $session->partSize;

        $bytesUploaded = 0;
        foreach ($plan->completedParts as $part) {
            $bytesUploaded += $this->partLength($this->partOffset($part['part_number'], $partSize), $partSize, $fileSize);
        }
        $partsCompleted = count($plan->completedParts);

        $uploaded = [];

        foreach ($plan->presignedUrls as $part) {
            $partNumber = $part['part_number'];
            $offset = $this->partOffset($partNumber, $partSize);
            $length = $this->partLength($offset, $partSize, $fileSize);

            $etag = $this->putWithRetry($part['url'], $filePath, $offset, $length);

            $uploaded[] = ['part_number' => $partNumber, 'etag' => $etag];
            $bytesUploaded += $length;
            $partsCompleted++;

            if ($onProgress instanceof Closure) {
                $continue = $onProgress(new UploadProgress(
                    bytesUploaded: $bytesUploaded,
                    totalBytes: $fileSize,
                    partsCompleted: $partsCompleted,
                    totalParts: $session->totalParts,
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

    /**
     * A file of another size would be cut at the wrong offsets, so it is refused before any part goes up.
     *
     * @throws InvalidArgumentException
     */
    private function sizeMatching(string $filePath, UploadSessionData $session): int
    {
        $fileSize = self::fileSize($filePath);

        if ($fileSize !== $session->fileSize) {
            throw new InvalidArgumentException(
                "'{$filePath}' is {$fileSize} bytes, but its Upload Session was started for {$session->fileSize}."
            );
        }

        return $fileSize;
    }

    /** Opens a fresh stream for each attempt. A failed attempt may have read part of the body, and reusing it would send the retry short. */
    private function putWithRetry(#[SensitiveParameter] string $url, string $filePath, int $offset, int $length): string
    {
        return $this->retryingStorage(static fn (): string => PresignedStorage::put(
            $url,
            new LimitStream(Utils::streamFor(Utils::tryFopen($filePath, 'rb')), $length, $offset),
            $length,
        ));
    }

    private function partOffset(int $partNumber, int $partSize): int
    {
        return ($partNumber - 1) * $partSize;
    }

    private function partLength(int $offset, int $partSize, int $fileSize): int
    {
        return min($partSize, $fileSize - $offset);
    }
}
