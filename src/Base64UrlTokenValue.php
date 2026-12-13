<?php

declare(strict_types=1);

namespace Componenta\Stdlib;

/**
 * Factories for a final value object with a fixed unpadded Base64URL format.
 * Each type defines its size, diagnostics and display policy.
 */
trait Base64UrlTokenValue
{
    /** @return positive-int */
    abstract private static function rawByteCount(): int;

    abstract private static function invalidValueMessage(): string;

    abstract private static function invalidLengthMessage(): string;

    private function __construct(
        #[\SensitiveParameter]
        private readonly string $value,
    ) {
        if (!RandomToken::matchesBase64Url($value, self::rawByteCount())) {
            throw new \InvalidArgumentException(self::invalidValueMessage());
        }
    }

    public static function generate(): self
    {
        return new self(RandomToken::generateBase64Url(self::rawByteCount()));
    }

    public static function fromString(#[\SensitiveParameter] string $value): self
    {
        return new self($value);
    }

    public static function fromBytes(#[\SensitiveParameter] string $bytes): self
    {
        if (strlen($bytes) !== self::rawByteCount()) {
            throw new \InvalidArgumentException(self::invalidLengthMessage());
        }

        return new self(RandomToken::encodeBase64Url($bytes));
    }

    public function toString(): string
    {
        return $this->value;
    }
}
