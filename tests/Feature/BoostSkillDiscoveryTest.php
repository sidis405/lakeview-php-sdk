<?php

declare(strict_types=1);

/**
 * Asserts the Boost discovery contract: the SKILL.md ships at the expected
 * path, opens with valid YAML frontmatter delimiters, and carries non-empty
 * `name` and `description` fields. These are the two fields Boost requires to
 * load and surface a skill from a vendor package.
 */
$skillPath = dirname(__DIR__, 2).'/resources/boost/skills/lakeview-sdk/SKILL.md';

it('ships the Boost skill file at the expected discovery path', function () use ($skillPath): void {
    expect(file_exists($skillPath))->toBeTrue(
        "SKILL.md not found at {$skillPath}. Boost cannot discover the skill without it."
    );
});

it('opens with valid YAML frontmatter delimiters', function () use ($skillPath): void {
    $contents = (string) file_get_contents($skillPath);

    expect($contents)->toStartWith('---')
        ->and($contents)->toContain("\n---\n");
});

it('has a non-empty name field in the frontmatter', function () use ($skillPath): void {
    $contents = (string) file_get_contents($skillPath);
    $frontmatter = boostSkillParseFrontmatter($contents);

    expect($frontmatter)->toHaveKey('name')
        ->and($frontmatter['name'])->not->toBeEmpty();
});

it('has a non-empty description field in the frontmatter', function () use ($skillPath): void {
    $contents = (string) file_get_contents($skillPath);
    $frontmatter = boostSkillParseFrontmatter($contents);

    expect($frontmatter)->toHaveKey('description')
        ->and($frontmatter['description'])->not->toBeEmpty();
});

it('carries a substantive body that teaches the SDK surface', function () use ($skillPath): void {
    $contents = (string) file_get_contents($skillPath);

    // A smoke guard against accidental truncation or a frontmatter-only file:
    // the body must still anchor on the core SDK surface this skill exists to teach.
    expect(strlen($contents))->toBeGreaterThan(2000)
        ->and($contents)->toContain('Lakeview::uploads()')
        ->and($contents)->toContain('operations()->wait(')
        ->and($contents)->toContain('lakeview.webhook');
});

/**
 * Extract the key-value pairs from the YAML frontmatter block.
 *
 * Reads only the first `---` delimited block and strips optional surrounding
 * single-quotes so the test does not depend on a full YAML parser. Handles
 * both bare values (`name: foo`) and single-quoted values (`description: 'bar'`).
 *
 * @return array<string, string>
 */
function boostSkillParseFrontmatter(string $contents): array
{
    $pattern = '/\A---\r?\n(.*?)\r?\n---\r?\n/s';

    if (preg_match($pattern, $contents, $matches) !== 1) {
        return [];
    }

    $fields = [];

    foreach (explode("\n", trim($matches[1])) as $line) {
        if (! str_contains($line, ':')) {
            continue;
        }

        [$key, $rest] = explode(':', $line, 2);
        $value = trim($rest);

        // Strip surrounding single quotes that YAML uses for multi-word strings.
        if (str_starts_with($value, "'") && str_ends_with($value, "'")) {
            $value = substr($value, 1, -1);
        }

        $fields[trim($key)] = $value;
    }

    return $fields;
}
