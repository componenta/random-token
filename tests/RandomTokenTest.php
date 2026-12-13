<?php

declare(strict_types=1);

use Componenta\Stdlib\RandomToken;

it('encodes binary data as unpadded Base64URL', function (string $bytes, string $expected): void {
    expect(RandomToken::encodeBase64Url($bytes))->toBe($expected)
        ->and(RandomToken::matchesBase64Url($expected, strlen($bytes)))->toBeTrue();
})->with([
    'one byte' => ['f', 'Zg'],
    'two bytes' => ['fo', 'Zm8'],
    'three bytes' => ['foo', 'Zm9v'],
    'four bytes' => ['foob', 'Zm9vYg'],
    'five bytes' => ['fooba', 'Zm9vYmE'],
    'six bytes' => ['foobar', 'Zm9vYmFy'],
    'URL-safe alphabet' => ["\xfb\xff\xff", '-___'],
    'zero byte' => ["\0", 'AA'],
    'all bits set' => ["\xff", '_w'],
]);

it('generates exact entropy-sized representations', function (int $bytes): void {
    $base64 = RandomToken::generateBase64Url($bytes);
    $hex = RandomToken::generateHex($bytes);
    $decoded = base64_decode(strtr($base64, '-_', '+/'), true);
    $hexBytes = hex2bin($hex);
    if ($decoded === false || $hexBytes === false) {
        throw new UnexpectedValueException('Generated tokens must decode to binary strings.');
    }

    expect(RandomToken::matchesBase64Url($base64, $bytes))->toBeTrue()
        ->and($decoded)->toBeString()
        ->and(strlen($decoded))->toBe($bytes)
        ->and(RandomToken::encodeBase64Url($decoded))->toBe($base64)
        ->and(RandomToken::matchesHex($hex, $bytes))->toBeTrue()
        ->and(strlen($hex))->toBe($bytes * 2)
        ->and(strlen($hexBytes))->toBe($bytes);
})->with([1, 2, 3, 4, 15, 16, 17, 31, 32, 33, 64, 257]);

it('uses 32 random bytes by default and does not reuse generated values', function (): void {
    $base64 = RandomToken::generateBase64Url();
    $hex = RandomToken::generateHex();

    expect(strlen($base64))->toBe(43)
        ->and(strlen($hex))->toBe(64)
        ->and(RandomToken::generateBase64Url())->not->toBe($base64)
        ->and(RandomToken::generateHex())->not->toBe($hex);
});

it('checks only the specified opaque Base64URL wire format', function (): void {
    expect(RandomToken::matchesBase64Url(str_repeat('a', 43), 32))->toBeTrue()
        ->and(RandomToken::matchesBase64Url(str_repeat('b', 22), 16))->toBeTrue()
        ->and(RandomToken::matchesBase64Url('Zg', 1))->toBeTrue()
        ->and(RandomToken::matchesBase64Url('Zh', 1))->toBeTrue()
        ->and(RandomToken::matchesBase64Url('Zm9v', 3))->toBeTrue()
        ->and(RandomToken::matchesBase64Url('Zm9vY', 3))->toBeFalse();
});

it('rejects invalid lengths and characters without decoding or coercion', function (): void {
    foreach (['', 'A', 'AAA', 'AAAA', 'A=', 'A+', 'A/', "A\n", "A\0", 'é', "A\xff"] as $value) {
        expect(RandomToken::matchesBase64Url($value, 1))->toBeFalse();
    }
    foreach (['', '0', '000', 'GG', 'AF', 'aF', "0\n", "0\0", 'é', "0\xff"] as $value) {
        expect(RandomToken::matchesHex($value, 1))->toBeFalse();
    }

    expect(RandomToken::matchesHex('af', 1))->toBeTrue()
        ->and(RandomToken::matchesHex('00', 1))->toBeTrue()
        ->and(RandomToken::matchesBase64Url('AA', 0))->toBeFalse()
        ->and(RandomToken::matchesBase64Url('AA', -1))->toBeFalse()
        ->and(RandomToken::matchesBase64Url('AA', PHP_INT_MAX))->toBeFalse()
        ->and(RandomToken::matchesHex('00', 0))->toBeFalse()
        ->and(RandomToken::matchesHex('00', -1))->toBeFalse()
        ->and(RandomToken::matchesHex('00', PHP_INT_MAX))->toBeFalse();
});

it('validates every byte against the two wire alphabets', function (): void {
    for ($i = 0; $i < 256; ++$i) {
        $value = 'A' . chr($i);
        expect(RandomToken::matchesBase64Url($value, 1))
            ->toBe(preg_match('/\A[A-Za-z0-9_-]{2}\z/D', $value) === 1);
        $hex = '0' . chr($i);
        expect(RandomToken::matchesHex($hex, 1))
            ->toBe(preg_match('/\A[a-f0-9]{2}\z/D', $hex) === 1);
    }
});

it('rejects invalid or unrepresentable generation sizes before calling the CSPRNG', function (int $bytes): void {
    expect(fn () => RandomToken::generateBase64Url($bytes))->toThrow(InvalidArgumentException::class)
        ->and(fn () => RandomToken::generateHex($bytes))->toThrow(InvalidArgumentException::class);
})->with([0, -1, PHP_INT_MIN, PHP_INT_MAX]);

it('rejects empty token source bytes', function (): void {
    expect(fn () => RandomToken::encodeBase64Url(''))->toThrow(InvalidArgumentException::class);
});
