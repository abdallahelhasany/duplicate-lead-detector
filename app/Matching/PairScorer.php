<?php

namespace App\Matching;

use App\Matching\Normalizers\NormalizedText;

/**
 * Scores one pair of leads. No database, no framework: give it two profiles
 * and it returns the combined score and the reasons that drove it.
 *
 * Signals combine as 1 - product(1 - weight). Two weak signals can add up to
 * a proposal, and no number of signals can exceed 1.
 */
final class PairScorer
{
    public function __construct(private readonly MatchingConfig $config = new MatchingConfig) {}

    public function score(LeadProfile $a, LeadProfile $b): PairScore
    {
        $reasons = [];

        $phones = array_values(array_intersect($a->phones, $b->phones));
        if ($phones !== []) {
            $reasons[] = $this->reason('phone', 'Same phone', $phones[0], $this->config->phoneWeight, null);
        }

        $emails = array_values(array_intersect($a->emails, $b->emails));
        if ($emails !== []) {
            $reasons[] = $this->reason('email', 'Same email', $emails[0], $this->config->emailWeight, null);
        }

        $domains = array_values(array_intersect($a->domains, $b->domains));
        if ($domains !== []) {
            $reasons[] = $this->reason('domain', 'Same company domain', $domains[0], $this->config->domainWeight, null);
        }

        $company = $this->bestNameMatch($a->companies, $b->companies);
        if ($company !== null && $company['similarity'] >= $this->config->nameThreshold) {
            $similarity = $company['similarity'];
            $label = $similarity >= 1.0 ? 'Same company name (after normalising)' : 'Similar company name';
            $reasons[] = $this->reason(
                'company',
                $label,
                $company['left'].' ≈ '.$company['right'],
                min($similarity, $this->config->companyCap),
                $similarity,
            );
        }

        $contact = $this->bestNameMatch($a->contacts, $b->contacts);
        if ($contact !== null && $contact['similarity'] >= $this->config->nameThreshold) {
            $reasons[] = $this->reason(
                'contact',
                'Similar contact name',
                $contact['left'].' ≈ '.$contact['right'],
                $this->config->contactNameWeight * $contact['similarity'],
                $contact['similarity'],
            );
        }

        $miss = 1.0;
        foreach ($reasons as $reason) {
            $miss *= 1 - $reason['weight'];
        }

        // Evidence never amounts to certainty: only a human merge settles it.
        return new PairScore(min(0.99, round(1 - $miss, 2)), $reasons);
    }

    public function isDuplicate(PairScore $score): bool
    {
        return $score->score >= $this->config->threshold;
    }

    /**
     * @param  list<NormalizedText>  $left
     * @param  list<NormalizedText>  $right
     * @return array{similarity: float, left: string, right: string}|null
     */
    private function bestNameMatch(array $left, array $right): ?array
    {
        $best = null;
        foreach ($left as $x) {
            foreach ($right as $y) {
                if ($x->isEmpty() || $y->isEmpty()) {
                    continue;
                }
                $similarity = StringSimilarity::names($x->tokens, $y->tokens);
                if ($best === null || $similarity > $best['similarity']) {
                    $best = ['similarity' => $similarity, 'left' => $x->display, 'right' => $y->display];
                }
            }
        }

        return $best;
    }

    /** @return array{code: string, label: string, detail: string, weight: float, similarity: float|null} */
    private function reason(string $code, string $label, string $detail, float $weight, ?float $similarity): array
    {
        return [
            'code' => $code,
            'label' => $label,
            'detail' => $detail,
            'weight' => round($weight, 4),
            'similarity' => $similarity === null ? null : round($similarity, 2),
        ];
    }
}
