---
paths:
    - 'tests/**'
---

# Tests

## Test our rules, not Saloon's

A test covers behaviour the SDK owns: the endpoint and body a request sends, how a DTO reads the wire, which exception an error code maps to, how polling and retries pace themselves. Saloon's own sending, Laravel's container and PHP's type checks get no test.

## One behaviour, one test

Before adding a test, grep for one that already covers the behaviour. Tests that differ only in their arrangement become one test with a dataset.

## Shared setup lives in tests/Pest.php

A helper two test files use lives in `tests/Pest.php` or `tests/Support/`, not copied into each file.

## A test must be able to fail

Arrange nothing the code under test is meant to do. Break the line the test is about and the test goes red.
