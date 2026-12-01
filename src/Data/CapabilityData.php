<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * An action the caller's token and Plan allow. `id` is the action's name, the same
 * name a resource lists in its available actions. `feature` is the Plan feature it
 * needs, or null when every Plan has it. `operationMethod` (lowercase) and `operationPath` (with a
 * placeholder such as `{video}` for each id) are the request that performs it.
 */
final readonly class CapabilityData
{
    use SerializesToArray;

    /**
     * @param  array<string, string>  $costModelMeters  The unit of each usage meter the action counts against, by meter name. It names the meters only; send the request as a dry run to see what one call would use.
     */
    public function __construct(
        public string $id,
        public string $ability,
        public ?string $feature,
        public array $costModelMeters,
        public string $operationMethod,
        public string $operationPath,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);
        $operation = $attrs->object('operation');

        $costModelMeters = [];
        foreach ($attrs->object('cost_model')->array('meters') as $meter) {
            $wireMeter = new WireAttributes((array) $meter);
            $costModelMeters[$wireMeter->string('meter')] = $wireMeter->string('unit');
        }

        return new self(
            id: $attrs->id(),
            ability: $attrs->string('ability'),
            feature: $attrs->nullableString('feature'),
            costModelMeters: $costModelMeters,
            operationMethod: $operation->string('method'),
            operationPath: $operation->string('path'),
        );
    }
}
