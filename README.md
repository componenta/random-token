# Componenta Random Token

Cryptographically secure generation of opaque Base64URL and lowercase hexadecimal tokens. PHP 8.4 or later, no runtime dependencies other than PHP.

```sh
composer require componenta/random-token
```

```php
use Componenta\Stdlib\RandomToken;

$secret = RandomToken::generateBase64Url(); // 32 random bytes, 43 characters
$selector = RandomToken::generateHex(16);  // 16 random bytes, 32 characters
```

## API

All methods on `RandomToken` are static.

| Signature | Contract |
|---|---|
| `generateBase64Url(int $bytes = 32): string` | Generate cryptographically random bytes using PHP's native CSPRNG; return unpadded RFC 4648 Base64URL. |
| `generateHex(int $bytes = 32): string` | Generate cryptographically random bytes; return lowercase hexadecimal. |
| `encodeBase64Url(string $bytes): string` | Encode non-empty binary data as unpadded Base64URL; does not generate randomness. |
| `matchesBase64Url(string $token, int $bytes): bool` | Check exact length for the stated raw byte count and the Base64URL alphabet. No padding or whitespace. |
| `matchesHex(string $token, int $bytes): bool` | Check exact length and lowercase hexadecimal alphabet. |

Length parameters specify **raw bytes**, not text characters. 16 bytes correspond to 128 bits of random input, 32 to 256 bits. The default is 32 bytes. Generation requires a positive, representable byte count and throws `InvalidArgumentException` for invalid sizes; use small, trusted sizes. Native CSPRNG failures propagate. There is no fallback RNG. Format predicates return false for nonpositive expected sizes.

`matchesBase64Url()` intentionally validates the lexical format of an opaque string, not the unused bits in its last character. Generated and encoded values are canonical; a successful format check alone does not prove canonical encoding, randomness, authenticity or ownership. Consumers must compare the original opaque string or its cryptographic digest, never decode and silently normalize presented credentials.

Token lifetimes, rotation, hashing, signing, storage, logging/redaction, one-time use and authentication policies belong to callers. Do not log the returned secrets. Input sizes must not be controlled by untrusted request parameters.

## Typed Base64URL values

Since 1.1, a final readonly class can use `Componenta\Stdlib\Base64UrlTokenValue` to define a distinct token type. Implement three private static methods.

| Method | Contract |
|---|---|
| `rawByteCount(): int` | Return the fixed positive number of raw bytes for this type. |
| `invalidValueMessage(): string` | Provide the exception message for malformed text. |
| `invalidLengthMessage(): string` | Provide the exception message for an incorrect number of raw bytes. |

The trait owns the private constructor. `generate()`, `fromString(string $value)` and `fromBytes(string $bytes)` return the declaring type. `toString()` returns the exact unpadded value. Both input factories throw `InvalidArgumentException` on invalid input. The class controls its debug and JSON output. See the [example type and contract tests](tests/Base64UrlTokenValueTest.php).

## Development

```sh
composer install
composer check
composer bench
```
