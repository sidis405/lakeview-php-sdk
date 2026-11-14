---
paths:
    - 'src/**'
---

# Source

## One rule, one place

A wire rule, a mapping or a default is written once, and every other site calls it. An error code maps to its exception in one table; a poll bound or a clamp is one constant.

## Code earns its place

Every class, method and parameter has a reader and owns behaviour its caller couldn't write in a line. A value object that only carries data between steps makes the code harder to read. Inline a wrapper that only passes through, a helper that serves one call site, and an override that only calls its parent. Delete what nothing reads.

## Comments say why

Write a comment or docblock only for a _why_ the code can't say, or a type PHPStan can't infer (generics, array shapes, closure signatures). Names and types already say _what_ a thing is. A precondition becomes code: take the value as an argument, type it, or check it.

## Every line reads once

A reader understands each line on one read. One callback per line; name intent instead of arithmetic tricks; prefer `=== null` checks that state the wire rule.

## Siblings do it one way

Requests, resources and DTOs for different endpoints do the same job the same way: a request names its endpoint and hydrates its DTO, a resource sends through `sendFor()`, a DTO reads the wire through `fromJsonApi()` or `fromArray()`.

## Handle the states that can happen

Checks, catches and fallbacks exist only for a state the server or the caller can produce: a missing optional field, a hostile retry hint, an expired presigned URL.

## The public API is a contract

Every public class, method, constructor parameter and property is used by callers outside this repo. Removing, renaming, finalizing or narrowing one is a breaking change: it needs `feat!` and a major-version note, never `refactor:`.
