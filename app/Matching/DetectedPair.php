<?php

namespace App\Matching;

final readonly class DetectedPair
{
    public function __construct(
        public int $a,
        public int $b,
        public PairScore $score,
    ) {}

    public function key(): string
    {
        return $this->a.'-'.$this->b;
    }
}
