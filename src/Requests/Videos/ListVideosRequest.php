<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * One page of videos, newest first, with its filters. The caller adds `page`
 * and asks again for each page up to `meta.last_page`.
 *
 * @implements ProducesDto<list<VideoData>>
 */
final class ListVideosRequest extends Request implements ProducesDto
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    /**
     * `$folderId` false asks for every video, null for the ones in no folder.
     * `$includeSubfolders` adds the videos in every folder inside `$folderId`. `$search`
     * keeps the videos whose title contains it, case ignored; `$readyOnly` the ones that can
     * play now; `$origin` the ones that came to exist one of these ways (`uploaded`,
     * `imported`, `live`).
     *
     * @param  string|list<string>|null  $origin
     * @param  list<string>  $tags
     * @param  array<string, string|int|float|bool|list<string>>  $customFields
     * @param  list<string>  $customFieldsMissing
     */
    public function __construct(
        private readonly int|string|false|null $folderId = false,
        private readonly array $tags = [],
        private readonly array $customFields = [],
        private readonly array $customFieldsMissing = [],
        private readonly bool $notMatchingFields = false,
        private readonly ?string $search = null,
        private readonly bool $readyOnly = false,
        private readonly string|array|null $origin = null,
        private readonly bool $includeSubfolders = false,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/videos';
    }

    /** @return list<VideoData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, VideoData::fromJsonApi(...));
    }

    /**
     * The server reads the string 'null' as "in no folder". A list is sent as
     * one filter with several values.
     *
     * @return array<string, string|list<string>>
     */
    #[Override]
    protected function defaultQuery(): array
    {
        $query = [];

        if ($this->folderId !== false) {
            $query['filter[folder_id]'] = $this->folderId === null ? 'null' : (string) $this->folderId;
        }

        // The server reads the subfolder filter only with a folder id.
        if ($this->includeSubfolders && $this->folderId !== false && $this->folderId !== null) {
            $query['filter[include_subfolders]'] = 'true';
        }

        if ($this->tags !== []) {
            $query['filter[tags]'] = implode(',', $this->tags);
        }

        foreach ($this->customFields as $key => $value) {
            $query["filter[custom_fields.{$key}]"] = is_array($value) ? $value : $this->filterValue($value);
        }

        if ($this->customFieldsMissing !== []) {
            $query['filter[custom_fields_missing]'] = implode(',', $this->customFieldsMissing);
        }

        if ($this->notMatchingFields) {
            $query['filter[not_matching_fields]'] = 'true';
        }

        if ($this->search !== null) {
            $query['filter[search]'] = $this->search;
        }

        if ($this->readyOnly) {
            $query['filter[status]'] = 'ready';
        }

        if ((array) $this->origin !== []) {
            $query['filter[origin]'] = implode(',', (array) $this->origin);
        }

        return $query;
    }

    private function filterValue(string|int|float|bool $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }
}
