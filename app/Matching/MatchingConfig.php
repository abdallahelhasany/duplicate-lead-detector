<?php

namespace App\Matching;

final readonly class MatchingConfig
{
    public function __construct(
        public float $threshold = 0.80,
        public float $nameThreshold = 0.85,
        public float $phoneWeight = 0.90,
        public float $emailWeight = 0.90,
        public float $domainWeight = 0.45,
        public float $companyCap = 0.95,
        public float $contactNameWeight = 0.40,
    ) {}

    public static function fromConfig(): self
    {
        $weights = (array) config('duplicates.weights', []);

        return new self(
            (float) config('duplicates.threshold', 0.80),
            (float) config('duplicates.name_threshold', 0.85),
            (float) ($weights['phone'] ?? 0.90),
            (float) ($weights['email'] ?? 0.90),
            (float) ($weights['domain'] ?? 0.45),
            (float) ($weights['company_cap'] ?? 0.95),
            (float) ($weights['contact_name'] ?? 0.40),
        );
    }
}
