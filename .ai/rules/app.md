---
paths:
    - 'src/**'
---

# Source

## One rule, one place

A wire rule, a mapping or a default is written once, and every other site calls it. An error code maps to its exception in one table; a poll bound or a clamp is one constant.

## Code earns its place

Every class, method and parameter has a reader and owns behaviour its caller couldn't write in a line. A value object that only carries data between steps makes the code harder to read. Inline a wrapper that only passes through, a helper that serves one call site, and an override that only calls its parent. Delete what nothing reads.

## Comments a newcomer can read

Write a comment or docblock only for a _why_ the code can't say, or a type the static analyser can't infer (generics, array shapes, a model's `@property`). Names, types and GLOSSARY.md already say _what_ a thing is. A precondition becomes code: take the value as an argument, type it, or check it.

Write each comment for a developer who is new to this file and reads only the comment and the code under it. If they would have to open another file or set a breakpoint to follow it, rewrite it. If it tells them nothing the code doesn't, delete it.

- Plain words. Say what happens in concrete terms, then why.
- One idea per sentence. Split a sentence that carries a "so", a "because" and an "unless" at once.
- No private shorthand ("terminal path", "the gate", "slot", "streak", "re-arm", "tick"). A domain term is fine if GLOSSARY.md defines it; anything else gets plain words.
- Say it positively. "Stays quiet until it recovers", not "does not re-alert unless a non-degraded reading".
- Name the consequence: what leaks, breaks or floods if someone changes this line.
- No history: no ticket or PR numbers, no "now", "previously", "used to", "new".
- Short: most comments are one to three sentences. A docblock states the contract (what goes in, what comes out, what it promises), not the steps.

Before:

    // The stream already holds its slot or plan and nothing expires it, so every
    // failure here releases it, through the same terminal path a webhook would use.

After:

    // By now the stream has reserved capacity, and nothing will free it
    // automatically. So any failure here must release it ourselves, using
    // the same code a provider's failure webhook uses.

Before:

    // Alerts once per streak, re-arming only after a healthy tick, so a persistently
    // degraded stream does not spam the log. A missing encode_speed (older box, or
    // not yet sampled) is not a sub-real-time reading.

After:

    // Logs once when a stream starts encoding too slowly, and stays quiet
    // until it recovers, so a stream that stays slow doesn't flood the log.

## Every line reads once

A reader understands each line on one read. One callback per line; name intent instead of arithmetic tricks; prefer `=== null` checks that state the wire rule.

## Siblings do it one way

Requests, resources and DTOs for different endpoints do the same job the same way: a request names its endpoint and hydrates its DTO, a resource sends through `sendFor()`, a DTO reads the wire through `fromJsonApi()` or `fromArray()`.

## Handle the states that can happen

Checks, catches and fallbacks exist only for a state the server or the caller can produce: a missing optional field, a hostile retry hint, an expired presigned URL.

## The public API is a contract

Every public class, method, constructor parameter and property is used by callers outside this repo. Removing, renaming, finalizing or narrowing one is a breaking change: it needs `feat!` and a major-version note, never `refactor:`.
