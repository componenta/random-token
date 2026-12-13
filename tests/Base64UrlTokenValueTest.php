<?php

declare(strict_types=1);

namespace Componenta\Stdlib\Tests;

use Componenta\Stdlib\Base64UrlTokenValue;

final readonly class ExampleToken
{
    use Base64UrlTokenValue;

    /** @return positive-int */
    private static function rawByteCount(): int
    {
        return 2;
    }

    private static function invalidValueMessage(): string
    {
        return 'Invalid example token.';
    }

    private static function invalidLengthMessage(): string
    {
        return 'Expected two bytes.';
    }
}

it('constructs the declaring type and preserves the exact unpadded wire value', function (): void {
    $value = ExampleToken::fromBytes(bytes: "\xfb\xff");

    expect($value)->toBeInstanceOf(ExampleToken::class)
        ->and($value->toString())->toBe('-_8')
        ->and(ExampleToken::fromString(value: '-_9')->toString())->toBe('-_9');
});

it('reports malformed wire values with the configured message', function (string $value): void {
    expect(fn () => ExampleToken::fromString($value))
        ->toThrow(\InvalidArgumentException::class, 'Invalid example token.');
})->with(['AA', 'AA=', 'a+b']);

it('reports incorrect byte counts before encoding', function (string $bytes): void {
    expect(fn () => ExampleToken::fromBytes($bytes))
        ->toThrow(\InvalidArgumentException::class, 'Expected two bytes.');
})->with(['', 'x', 'xxx']);

it('generates the configured number of bytes and returns the declaring type', function (): void {
    $generated = ExampleToken::generate();

    expect($generated)->toBeInstanceOf(ExampleToken::class)
        ->and($generated->toString())->toMatch('/\A[A-Za-z0-9_-]{3}\z/');
});
