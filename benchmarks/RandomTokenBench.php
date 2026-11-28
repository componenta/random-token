<?php

declare(strict_types=1);

namespace Componenta\Stdlib\Benchmarks;

use Componenta\Stdlib\RandomToken;
use PhpBench\Attributes as Bench;

#[Bench\Revs(1000)]
#[Bench\Iterations(5)]
final class RandomTokenBench
{
    private string $base64;
    private string $hex;
    private string $bytes;

    public function __construct()
    {
        $this->bytes = random_bytes(32);
        $this->base64 = RandomToken::encodeBase64Url($this->bytes);
        $this->hex = bin2hex($this->bytes);
    }

    public function benchGenerateBase64Url(): void
    {
        RandomToken::generateBase64Url();
    }

    public function benchGenerateHex(): void
    {
        RandomToken::generateHex();
    }

    public function benchEncodeBase64Url(): void
    {
        RandomToken::encodeBase64Url($this->bytes);
    }

    public function benchMatchesBase64Url(): void
    {
        RandomToken::matchesBase64Url($this->base64, 32);
    }

    public function benchMatchesHex(): void
    {
        RandomToken::matchesHex($this->hex, 32);
    }
}
