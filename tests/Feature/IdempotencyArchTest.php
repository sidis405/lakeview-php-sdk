<?php

declare(strict_types=1);

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Tests\Support\RequestClasses;
use PHPUnit\Framework\Assert;
use Saloon\Enums\Method;

dataset('mutatingRequests', fn (): array => RequestClasses::dataset([Method::POST, Method::PUT, Method::PATCH, Method::DELETE]));
dataset('readRequests', fn (): array => RequestClasses::dataset([Method::GET]));

it('guards that every mutating request carries an idempotency key', function (string $fqcn): void {
    Assert::assertContains(
        HasIdempotencyKey::class,
        class_uses_recursive($fqcn),
        "{$fqcn} is a mutating request but does not use the HasIdempotencyKey trait. ".
        'Every POST/PUT/PATCH/DELETE request must stamp an Idempotency-Key.'
    );
})->with('mutatingRequests');

it('keeps read requests free of the idempotency key trait', function (string $fqcn): void {
    Assert::assertNotContains(
        HasIdempotencyKey::class,
        class_uses_recursive($fqcn),
        "{$fqcn} is a GET request and must not carry the HasIdempotencyKey trait."
    );
})->with('readRequests');

it('classifies every request as either mutating or read', function (): void {
    $classified = count(RequestClasses::dataset([Method::POST, Method::PUT, Method::PATCH, Method::DELETE]))
        + count(RequestClasses::dataset([Method::GET]));

    expect($classified)->toBe(count(RequestClasses::all()));
});
