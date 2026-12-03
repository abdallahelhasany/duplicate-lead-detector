<?php

namespace App\Matching\Normalizers;

/**
 * A name reduced to comparable keys. Each token is a phonetic skeleton or a
 * glossary key, so Arabic and English spellings of the same word share a token.
 */
final readonly class NormalizedText
{
    /** @param  list<string>  $tokens */
    public function __construct(
        public string $display,
        public array $tokens,
    ) {}

    public function key(): string
    {
        return implode(' ', $this->tokens);
    }

    public function isEmpty(): bool
    {
        return $this->tokens === [];
    }
}
