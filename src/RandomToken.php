<?php

declare(strict_types=1);

namespace Componenta\Stdlib;

use InvalidArgumentException;

/**
 * Cryptographically secure, opaque tokens represented as unpadded Base64URL
 * or lowercase hexadecimal strings. Length arguments are numbers of raw bytes.
 */
final class RandomToken
{
    private const string BASE64_URL_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
    private const string HEX_ALPHABET = '0123456789abcdef';

    private function __construct() {}

    /** Generate a token using PHP's operating-system CSPRNG. */
    public static function generateBase64Url(int $bytes = 32): string
    {
        self::assertByteCount($bytes);

        return self::encodeBase64Url(\random_bytes($bytes));
    }

    /** Generate a lowercase hexadecimal token using PHP's operating-system CSPRNG. */
    public static function generateHex(int $bytes = 32): string
    {
        self::assertByteCount($bytes);

        return \bin2hex(\random_bytes($bytes));
    }

    /** Encode non-empty caller-supplied bytes; does not introduce randomness. */
    public static function encodeBase64Url(#[\SensitiveParameter] string $bytes): string
    {
        self::assertByteCount(strlen($bytes));

        return \rtrim(\strtr(\base64_encode($bytes), '+/', '-_'), '=');
    }

    /**
     * Check the exact unpadded wire length and Base64URL alphabet.
     * This is a lexical check of an opaque token, not a decoder or an
     * entropy test; unused trailing bits are intentionally not inspected.
     */
    public static function matchesBase64Url(#[\SensitiveParameter] string $token, int $bytes): bool
    {
        if ($bytes < 1) {
            return false;
        }

        $length = strlen($token);
        $remainder = $length % 4;
        if ($remainder === 1 || intdiv($length, 4) * 3 + intdiv($remainder * 3, 4) !== $bytes) {
            return false;
        }

        return strspn($token, self::BASE64_URL_ALPHABET) === $length;
    }

    /** Check the exact wire length and lowercase hexadecimal alphabet. */
    public static function matchesHex(#[\SensitiveParameter] string $token, int $bytes): bool
    {
        if ($bytes < 1) {
            return false;
        }

        $length = strlen($token);
        return $length % 2 === 0
            && intdiv($length, 2) === $bytes
            && strspn($token, self::HEX_ALPHABET) === $length;
    }

    /** @phpstan-assert positive-int $bytes */
    private static function assertByteCount(int $bytes): void
    {
        // Both encodings must fit in a PHP string. Allocation limits can be
        // lower; callers should use trusted, small token sizes.
        if ($bytes < 1 || $bytes > intdiv(PHP_INT_MAX, 2)) {
            throw new InvalidArgumentException('Token byte count is outside the supported range.');
        }
    }
}
