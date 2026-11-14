<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Tests\Support;

use Opis\JsonSchema\ValidationResult;
use Opis\JsonSchema\Validator;
use RuntimeException;

/**
 * Validates a response body against the committed `openapi/v1.json`, so a fake
 * test's fixture is proven to be a body the real API could send.
 *
 * OpenAPI 3.1 schemas are JSON Schema 2020-12. The whole spec is registered as
 * one document under a stable base URI so its internal `$ref`s resolve, and a
 * body is validated by JSON pointer into that tree.
 */
final class OpenApiSpec
{
    private const URI = 'https://lakeview.test/openapi/v1.json';

    private static ?Validator $validator = null;

    /** @var array<string, mixed>|null */
    private static ?array $spec = null;

    /**
     * @param  array<string, mixed>  $body
     */
    public static function validateResponse(array $body, string $method, string $path, int $status): ValidationResult
    {
        /** @var array<string, mixed> $content */
        $content = self::spec()['paths'][$path][$method]['responses'][(string) $status]['content']
            ?? throw new RuntimeException("No response content for {$method} {$path} {$status}.");

        // JSON:API operations answer in application/vnd.api+json and search in
        // application/json, so the media type is read rather than assumed.
        $mediaType = (string) array_key_first($content);

        $segments = ['paths', $path, $method, 'responses', (string) $status, 'content', $mediaType, 'schema'];

        return self::validate($body, '/'.implode('/', array_map(self::pointerToken(...), $segments)));
    }

    /**
     * @param  array<string, mixed>  $body
     */
    public static function validateComponent(array $body, string $schema): ValidationResult
    {
        return self::validate($body, '/components/schemas/'.self::pointerToken($schema));
    }

    public static function explain(ValidationResult $result): string
    {
        $error = $result->error();

        if ($error === null) {
            return '(valid)';
        }

        $lines = [$error->message()];
        foreach ($error->subErrors() as $sub) {
            $lines[] = '  at /'.implode('/', $sub->data()->fullPath()).': '.$sub->message();
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private static function validate(array $body, string $pointer): ValidationResult
    {
        // opis reads JSON objects as stdClass, so the body is re-decoded as one.
        $data = json_decode((string) json_encode($body), false);

        return self::validator()->validate($data, self::URI.'#'.$pointer);
    }

    /**
     * Escape one JSON-pointer token, then percent-encode the braces of path
     * templates, which are illegal in a URI fragment.
     */
    private static function pointerToken(string $token): string
    {
        return strtr(str_replace(['~', '/'], ['~0', '~1'], $token), ['{' => '%7B', '}' => '%7D']);
    }

    private static function validator(): Validator
    {
        if (self::$validator === null) {
            self::$validator = new Validator;
            self::$validator->resolver()->registerRaw(json_decode(self::json(), false), self::URI);
        }

        return self::$validator;
    }

    /**
     * @return array<string, mixed>
     */
    private static function spec(): array
    {
        /** @var array<string, mixed> */
        return self::$spec ??= json_decode(self::json(), true);
    }

    private static function json(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2).'/openapi/v1.json');
    }
}
