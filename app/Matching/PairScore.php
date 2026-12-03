<?php

namespace App\Matching;

final readonly class PairScore
{
    /**
     * @param  list<array{code: string, label: string, detail: string, weight: float, similarity: float|null}>  $reasons
     */
    public function __construct(
        public float $score,
        public array $reasons,
    ) {}

    public function isEmpty(): bool
    {
        return $this->reasons === [];
    }

    public function has(string $code): bool
    {
        foreach ($this->reasons as $reason) {
            if ($reason['code'] === $code) {
                return true;
            }
        }

        return false;
    }
}
