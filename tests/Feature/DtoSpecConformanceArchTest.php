<?php

declare(strict_types=1);

use Lakeview\Sdk\Data\AccountEmbedOriginsData;
use Lakeview\Sdk\Data\AccountOverageBudgetData;
use Lakeview\Sdk\Data\ApiTokenData;
use Lakeview\Sdk\Data\AssetData;
use Lakeview\Sdk\Data\AudioTrackData;
use Lakeview\Sdk\Data\CaptionTranslationData;
use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Data\CostMeterData;
use Lakeview\Sdk\Data\DuplicateContentData;
use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Data\ExportObjectData;
use Lakeview\Sdk\Data\ExportVideoData;
use Lakeview\Sdk\Data\ImportData;
use Lakeview\Sdk\Data\LivePlaybackData;
use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Data\LiveTranscriptConnectionData;
use Lakeview\Sdk\Data\LiveTranscriptData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\PlaybackData;
use Lakeview\Sdk\Data\RenditionData;
use Lakeview\Sdk\Data\SearchResultData;
use Lakeview\Sdk\Data\StorageStatsData;
use Lakeview\Sdk\Data\UploadPlan;
use Lakeview\Sdk\Data\UploadProgress;
use Lakeview\Sdk\Data\UploadResult;
use Lakeview\Sdk\Data\UploadSessionData;
use Lakeview\Sdk\Data\UsageStatsData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Data\WebhookDeadLetterData;
use Lakeview\Sdk\Data\WebhookDeliveryAttemptData;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Lakeview\Sdk\Data\WebhookSecretData;
use PHPUnit\Framework\Assert;

/**
 * The DTO field-drift gate.
 *
 * The 25 flat DTOs under src/Data are hand-maintained mirrors of the JSON:API
 * (and a few plain-JSON) response schemas in the frozen openapi/v1.json snapshot.
 * That snapshot is regenerated in the Lakeview monolith and synced into this SDK
 * via `composer sync-spec`; nothing else keeps the DTO field set equal to the
 * contract. This gate turns silent field-level drift into a red CI check, in both
 * directions:
 *
 *   Direction 1 (contract -> DTO): every attribute the frozen schema declares must
 *   have a constructor parameter on the mirroring DTO. When the contract grows an
 *   attribute the DTO does not carry, the DTO is silently dropping data the server
 *   now sends; this fails loudly and names the missing field.
 *
 *   Direction 2 (DTO -> contract): every constructor parameter must be traceable to
 *   a spec attribute (by camelCase), to the resource `id`, or to an explicit,
 *   per-DTO allowlist of SDK-side/derived fields (relationship-derived ids,
 *   meta-derived actions, sub-object flattenings, document-meta fallbacks). An
 *   unlisted extra parameter means the DTO claims a field the contract does not
 *   define, and fails.
 *
 * Structure discovered in openapi/v1.json (design is built from the real shapes,
 * not assumption):
 *   - JSON:API resource schemas (VideoResource, OperationResource, ...) carry their
 *     field set under `properties.attributes.properties`; the resource `id`/`type`
 *     live as top-level `properties` and are handled separately.
 *   - A few schemas are flat, non-JSON:API shapes: `OperationCost` (the cost
 *     envelope), its nested `meters.items`, the plain `/v1/search` response
 *     envelope, and the export manifest's nested `videos.items`.
 *   - Some DTO parameters flatten a nested spec sub-object into several scalar
 *     fields (e.g. `attributes.progress` -> progressPercentage + progressStages,
 *     `attributes.rollup` -> rollupTotal/Landed/Failed/Skipped). These are captured
 *     with an alias (one representative parameter satisfies direction 1) plus
 *     allowlist entries for the remaining flattened fields.
 *
 * Pure reflection + JSON parsing; no HTTP, no opis.
 */

/**
 * Every DTO that mirrors a spec schema, mapped to the schema's location in
 * openapi/v1.json.
 *
 * `mode` selects how the field set is read from the located node:
 *   - 'jsonapi': fields are the keys of `properties.attributes.properties`
 *     (the resource `id`/`type` envelope is handled separately).
 *   - 'flat':    fields are the keys of `properties` (a plain, non-JSON:API shape).
 *
 * `path` is the sequence of keys from the spec root to the schema node.
 * `aliases` maps a snake_case spec field to the DTO parameter that carries it when
 * the DTO renames it or projects a sub-object onto a representative parameter (so
 * a plain camelCase match would miss it).
 *
 * @return array<string, array{dto: class-string, label: string, mode: string, path: list<string>, aliases: array<string, string>}>
 */
function dtoSchemaMappings(): array
{
    $componentsBase = ['components', 'schemas'];

    return [
        'VideoData' => [
            'dto' => VideoData::class,
            'label' => 'VideoResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'VideoResource'],
            'aliases' => [],
        ],
        'OperationData' => [
            'dto' => OperationData::class,
            'label' => 'OperationResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'OperationResource'],
            // `progress` and `error` are nested sub-objects flattened onto scalar fields.
            'aliases' => ['progress' => 'progressPercentage', 'error' => 'errorClass'],
        ],
        'UploadSessionData' => [
            'dto' => UploadSessionData::class,
            'label' => 'UploadSessionResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'UploadSessionResource'],
            'aliases' => [],
        ],
        'LiveStreamData' => [
            'dto' => LiveStreamData::class,
            // Gated against the base resource; the credential-only `ingest` sub-object
            // (LiveStreamCredentialResource) is projected onto allowlisted fields below.
            'label' => 'LiveStreamResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'LiveStreamResource'],
            'aliases' => [],
        ],
        'LivePlaybackData' => [
            'dto' => LivePlaybackData::class,
            'label' => 'LivePlaybackResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'LivePlaybackResource'],
            'aliases' => [],
        ],
        'PlaybackData' => [
            'dto' => PlaybackData::class,
            'label' => 'PlaybackResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'PlaybackResource'],
            'aliases' => [],
        ],
        'RenditionData' => [
            'dto' => RenditionData::class,
            'label' => 'RenditionResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'RenditionResource'],
            'aliases' => [],
        ],
        'AudioTrackData' => [
            'dto' => AudioTrackData::class,
            'label' => 'AudioTrackResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'AudioTrackResource'],
            'aliases' => [],
        ],
        'AssetData' => [
            'dto' => AssetData::class,
            'label' => 'AssetResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'AssetResource'],
            // The asset's own kind lives in `attributes.type`; renamed to `assetType`
            // so it does not collide with the JSON:API resource-level `type`.
            'aliases' => ['type' => 'assetType'],
        ],
        'ImportData' => [
            'dto' => ImportData::class,
            'label' => 'ImportOperationResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'ImportOperationResource'],
            // `rollup` is a nested sub-object flattened onto rollupTotal/Landed/Failed/Skipped.
            'aliases' => ['rollup' => 'rollupTotal'],
        ],
        'ApiTokenData' => [
            'dto' => ApiTokenData::class,
            // The issued-token variant is the superset; it adds the one-time `token`.
            'label' => 'IssuedApiTokenResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'IssuedApiTokenResource'],
            // The one-time plaintext `token` is surfaced as `plainTextToken`.
            'aliases' => ['token' => 'plainTextToken'],
        ],
        'WebhookDeadLetterData' => [
            'dto' => WebhookDeadLetterData::class,
            'label' => 'WebhookDeadLetterResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'WebhookDeadLetterResource'],
            'aliases' => [],
        ],
        'WebhookDeliveryAttemptData' => [
            'dto' => WebhookDeliveryAttemptData::class,
            'label' => 'WebhookDeliveryAttemptResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'WebhookDeliveryAttemptResource'],
            'aliases' => [],
        ],
        'AccountOverageBudgetData' => [
            'dto' => AccountOverageBudgetData::class,
            'label' => 'AccountOverageBudgetResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'AccountOverageBudgetResource'],
            'aliases' => [],
        ],
        'AccountEmbedOriginsData' => [
            'dto' => AccountEmbedOriginsData::class,
            'label' => 'AccountEmbedOriginsResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'AccountEmbedOriginsResource'],
            'aliases' => [],
        ],
        'DuplicateContentData' => [
            'dto' => DuplicateContentData::class,
            'label' => 'DuplicateContentResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'DuplicateContentResource'],
            'aliases' => [],
        ],
        'CaptionTranslationData' => [
            'dto' => CaptionTranslationData::class,
            'label' => 'CaptionTranslationResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'CaptionTranslationResource'],
            'aliases' => [],
        ],
        'StorageStatsData' => [
            'dto' => StorageStatsData::class,
            'label' => 'StorageSyncStatusResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'StorageSyncStatusResource'],
            'aliases' => [],
        ],
        'UsageStatsData' => [
            'dto' => UsageStatsData::class,
            'label' => 'AccountUsageResource',
            'mode' => 'jsonapi',
            'path' => [...$componentsBase, 'AccountUsageResource'],
            // `entitlements` is a sub-object; only its `live_streaming` flag is projected.
            'aliases' => ['entitlements' => 'liveStreaming'],
        ],
        'CostEnvelopeData' => [
            'dto' => CostEnvelopeData::class,
            'label' => 'OperationCost',
            'mode' => 'flat',
            'path' => [...$componentsBase, 'OperationCost'],
            'aliases' => [],
        ],
        'CostMeterData' => [
            'dto' => CostMeterData::class,
            'label' => 'OperationCost.meters.items',
            'mode' => 'flat',
            'path' => [...$componentsBase, 'OperationCost', 'properties', 'meters', 'items'],
            'aliases' => [],
        ],
        'SearchResultData' => [
            'dto' => SearchResultData::class,
            // The plain (non-JSON:API) search envelope; anyOf[0] is the index-available
            // branch carrying the full field set.
            'label' => 'GET /v1/search 200 (index-available branch)',
            'mode' => 'flat',
            'path' => [
                'paths', '/v1/search', 'get', 'responses', '200',
                'content', 'application/json', 'schema', 'anyOf', '0',
            ],
            // The matched rows arrive under `data`; the DTO surfaces them as `items`.
            'aliases' => ['data' => 'items'],
        ],
        'ExportVideoData' => [
            'dto' => ExportVideoData::class,
            // The export manifest's per-video entry. The `/v1/exports/{export}` variant
            // pins a real `videos.items` object schema (the `/videos/{id}/export` variant
            // only pins a single-element prefixItems tuple), so gate against this one.
            'label' => 'GET /v1/exports/{export} 200 meta.manifest.videos.items',
            'mode' => 'flat',
            'path' => [
                'paths', '/v1/exports/{export}', 'get', 'responses', '200',
                'content', 'application/vnd.api+json', 'schema',
                'properties', 'meta', 'properties', 'manifest',
                'properties', 'videos', 'items',
            ],
            'aliases' => [],
        ],
    ];
}

/**
 * DTOs under src/Data deliberately NOT field-gated, each with the reason. Kept
 * explicit so a completeness check can prove every DTO is either mapped or
 * consciously excluded — a newly added DTO cannot silently escape the gate.
 *
 * @var array<class-string, string>
 */
const DTO_GATE_EXCLUSIONS = [
    // SDK-side orchestration values with no wire schema behind them.
    UploadPlan::class => 'SDK-side upload orchestration value; not a projection of any response schema.',
    UploadProgress::class => 'SDK-side upload progress value; not a projection of any response schema.',
    UploadResult::class => 'SDK-side upload result value; not a projection of any response schema.',
    PaginatedCollection::class => 'Generic list wrapper (data items only), not a mirror of a single resource schema.',

    // Underspecified / example-snapshot spec shapes with nothing stable to gate against.
    // These are honest FINDINGS, reported by the WP4 gate rather than papered over:
    WebhookEndpointData::class => 'FINDING: WebhookEndpointResource in the frozen spec is an attribute-less stub (only id/type); the response schema declares none of the fields the endpoint actually returns (url, subscriptions, status, is_default, timestamps), so there is no attribute schema to gate the DTO against.',
    WebhookSecretData::class => 'FINDING: the one-time `signing_secret` this DTO carries appears nowhere in the frozen spec, and its source WebhookEndpointResource is an attribute-less stub; nothing to gate against.',
    ExportObjectData::class => 'FINDING: the export manifest pins `objects.items` as the open schema `{}` in every response variant, so the object-entry field set is unconstrained by the contract; nothing to gate against.',
    ExportManifestData::class => 'The manifest is a flattening projection of a bespoke, example-derived inline shape (nested export{} and counts{} groups plus arrays collapsed into flat scalars); it mirrors no 1:1 field schema. Its gate-able child element is covered by ExportVideoData.',
    LiveTranscriptData::class => 'Nested projection of LivePlaybackResource.attributes.transcript, not a standalone resource schema.',
    LiveTranscriptConnectionData::class => 'Nested projection of LivePlaybackResource.attributes.transcript.connection, not a standalone resource schema.',
];

/**
 * Convert a snake_case spec field key to the camelCase constructor-parameter name
 * the DTO convention uses (e.g. poll_after_seconds -> pollAfterSeconds).
 */
function dtoCamelCase(string $snake): string
{
    $parts = explode('_', $snake);
    $head = array_shift($parts);

    return $head.implode('', array_map('ucfirst', $parts));
}

/**
 * Walk the decoded spec to the schema node a mapping points at.
 *
 * @param  array<string, mixed>  $spec
 * @param  list<string>  $path
 * @return array<string, mixed>
 */
function dtoResolveSchemaNode(array $spec, array $path): array
{
    $node = $spec;

    foreach ($path as $key) {
        Assert::assertIsArray(
            $node,
            'Expected an object while resolving spec path segment `'.$key.'`.'
        );
        Assert::assertArrayHasKey(
            $key,
            $node,
            "The frozen openapi/v1.json no longer has `{$key}` on the mapped schema path (".
            implode(' -> ', $path).'). The contract shape shifted under a DTO mapping; '.
            'update dtoSchemaMappings() to point at the new location.'
        );
        /** @var array<string, mixed> $node */
        $node = $node[$key];
    }

    return $node;
}

/**
 * The set of spec field keys a mapping exposes, read according to its mode.
 *
 * @param  array{mode: string, path: list<string>}  $mapping
 * @return list<string>
 */
function dtoSpecFieldKeys(array $mapping): array
{
    $spec = dtoLoadSpec();
    $node = dtoResolveSchemaNode($spec, $mapping['path']);

    if ($mapping['mode'] === 'jsonapi') {
        $attributes = $node['properties']['attributes']['properties'] ?? null;
        Assert::assertIsArray(
            $attributes,
            'Mapped JSON:API schema at '.implode(' -> ', $mapping['path']).
            ' has no properties.attributes.properties; the resource shape changed.'
        );

        return array_keys($attributes);
    }

    $properties = $node['properties'] ?? null;
    Assert::assertIsArray(
        $properties,
        'Mapped flat schema at '.implode(' -> ', $mapping['path']).' has no properties.'
    );

    return array_keys($properties);
}

/**
 * The constructor parameter names of a DTO.
 *
 * @param  class-string  $dto
 * @return list<string>
 */
function dtoConstructorParameters(string $dto): array
{
    $constructor = (new ReflectionClass($dto))->getConstructor();

    if ($constructor === null) {
        return [];
    }

    return array_map(
        static fn (ReflectionParameter $p): string => $p->getName(),
        $constructor->getParameters(),
    );
}

/**
 * Load and cache the decoded frozen spec.
 *
 * @return array<string, mixed>
 */
function dtoLoadSpec(): array
{
    static $spec = null;

    if ($spec === null) {
        /** @var array<string, mixed> $spec */
        $spec = json_decode(
            (string) file_get_contents(dirname(__DIR__, 2).'/openapi/v1.json'),
            true,
        );
    }

    return $spec;
}

/**
 * Per-DTO allowlist of constructor parameters that are legitimately NOT a direct
 * mirror of a spec attribute: relationship-derived ids, included-hydrated DTOs,
 * meta-derived fields, sub-object flattenings, and document-meta fallbacks. Every
 * entry is justified; an unlisted extra parameter fails direction 2.
 *
 * @var array<string, array<string, string>>
 */
const DTO_DERIVED_PARAMETERS = [
    'VideoData' => [
        'renditionIds' => 'Resource-identifier ids from relationships.renditions.data.',
        'assetIds' => 'Resource-identifier ids from relationships.assets.data.',
        'latestProcessingJobId' => 'Resource-identifier id from relationships.latestProcessingJob.data.id.',
        'renditions' => 'Full RenditionData DTOs hydrated from the top-level `included` array.',
        'availableActions' => 'Action slugs from data.meta.available_actions.',
    ],
    'OperationData' => [
        'progressStages' => 'Flattened from attributes.progress.stages (sibling of the progress->progressPercentage alias).',
        'errorReason' => 'Flattened from attributes.error.reason (sibling of the error->errorClass alias).',
    ],
    'LiveStreamData' => [
        'ingestServerUrl' => 'Flattened from LiveStreamCredentialResource.attributes.ingest.server_url; disclosed once on reserve, absent from the base resource.',
        'ingestStreamKey' => 'Flattened from LiveStreamCredentialResource.attributes.ingest.stream_key; disclosed once on reserve.',
        'availableActions' => 'Action slugs from data.meta.available_actions.',
    ],
    'LivePlaybackData' => [
        'transcript' => 'The live transcript attribute is landing in the server contract in parallel with this SDK change.',
    ],
    'ImportData' => [
        'rollupLanded' => 'Flattened from attributes.rollup.landed (sibling of the rollup->rollupTotal alias).',
        'rollupFailed' => 'Flattened from attributes.rollup.failed.',
        'rollupSkipped' => 'Flattened from attributes.rollup.skipped.',
        'pollAfterSeconds' => 'Read from the top-level document meta.poll_after_seconds; the import resource carries no per-attribute poll hint.',
    ],
];

dataset('dtoSchemaMappings', array_map(
    static fn (string $name): array => [$name],
    array_keys(dtoSchemaMappings()),
));

it('carries a DTO constructor parameter for every attribute the frozen contract declares', function (string $name): void {
    $mapping = dtoSchemaMappings()[$name];

    $specKeys = dtoSpecFieldKeys($mapping);
    $params = dtoConstructorParameters($mapping['dto']);
    $dto = $mapping['dto'];

    foreach ($specKeys as $key) {
        $expected = $mapping['aliases'][$key] ?? dtoCamelCase($key);

        Assert::assertContains(
            $expected,
            $params,
            "The frozen contract schema `{$mapping['label']}` declares attribute `{$key}` ".
            "(expected as constructor parameter `\${$expected}`), but {$dto} does not carry it. ".
            'The frozen contract grew an attribute the DTO is silently dropping: add the '.
            'parameter, or record a rename in the mapping aliases.'
        );
    }
})->with('dtoSchemaMappings');

it('accounts for every DTO constructor parameter against the frozen contract', function (string $name): void {
    $mapping = dtoSchemaMappings()[$name];

    $specKeys = dtoSpecFieldKeys($mapping);
    $params = dtoConstructorParameters($mapping['dto']);
    $dto = $mapping['dto'];

    // Every parameter a spec field is expected to satisfy (camelCase or aliased).
    $expectedFromSpec = array_map(
        static fn (string $key): string => $mapping['aliases'][$key] ?? dtoCamelCase($key),
        $specKeys,
    );

    $derived = DTO_DERIVED_PARAMETERS[$name] ?? [];

    foreach ($params as $param) {
        $accounted = $param === 'id'
            || in_array($param, $expectedFromSpec, true)
            || array_key_exists($param, $derived);

        Assert::assertTrue(
            $accounted,
            "{$dto} carries constructor parameter `\${$param}`, which maps to no attribute in ".
            "the frozen contract schema `{$mapping['label']}`, is not the resource `id`, and is ".
            'not in the DTO_DERIVED_PARAMETERS allowlist. The DTO carries a field the frozen '.
            'contract does not define: remove it, correct its name to match the spec attribute, '.
            'or allowlist it as an SDK-side/derived field with a justification.'
        );
    }
})->with('dtoSchemaMappings');

it('maps or consciously excludes every DTO under src/Data, so none escapes the gate', function (): void {
    $root = dirname(__DIR__, 2).'/src/Data';
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );

    $mappedClasses = array_map(
        static fn (array $mapping): string => $mapping['dto'],
        dtoSchemaMappings(),
    );

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $fqcn = 'Lakeview\\Sdk\\Data\\'.$file->getBasename('.php');

        // Traits/interfaces (e.g. SerializesToArray) are not DTOs.
        if (! class_exists($fqcn)) {
            continue;
        }

        $isMapped = in_array($fqcn, $mappedClasses, true);
        $isExcluded = array_key_exists($fqcn, DTO_GATE_EXCLUSIONS);

        Assert::assertTrue(
            $isMapped || $isExcluded,
            "{$fqcn} is a DTO under src/Data that is neither field-gated in dtoSchemaMappings() ".
            'nor listed in DTO_GATE_EXCLUSIONS. A DTO has been added without wiring it into the '.
            'spec-conformance gate: map it to its schema, or exclude it with a documented reason.'
        );

        Assert::assertFalse(
            $isMapped && $isExcluded,
            "{$fqcn} is both mapped and excluded; a DTO must be exactly one of the two."
        );
    }
});
