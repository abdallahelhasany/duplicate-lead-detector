<?php

namespace App\Matching;

/**
 * Finds duplicate pairs in a list of profiles without comparing every lead to
 * every other. Leads are first bucketed by phone, email, domain and the start
 * of each company word; only leads sharing a bucket are scored.
 */
final class DuplicateFinder
{
    public function __construct(private readonly PairScorer $scorer = new PairScorer) {}

    /**
     * @param  list<LeadProfile>  $profiles
     * @param  list<int>|null  $focus  only report pairs that involve one of these leads
     * @return list<DetectedPair> ordered by score, highest first; each pair once, lower id first
     */
    public function find(array $profiles, ?array $focus = null): array
    {
        $byId = [];
        foreach ($profiles as $profile) {
            $byId[$profile->id] = $profile;
        }

        $buckets = [];
        foreach ($byId as $profile) {
            foreach ($this->bucketKeys($profile) as $key) {
                $buckets[$key][$profile->id] = true;
            }
        }

        $focusSet = $focus === null ? null : array_flip($focus);
        $seen = [];
        $pairs = [];

        foreach ($buckets as $members) {
            $ids = array_keys($members);
            sort($ids);
            $count = count($ids);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $a = $ids[$i];
                    $b = $ids[$j];
                    $key = $a.'-'.$b;
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;

                    if ($focusSet !== null && ! isset($focusSet[$a]) && ! isset($focusSet[$b])) {
                        continue;
                    }

                    $score = $this->scorer->score($byId[$a], $byId[$b]);
                    if (! $score->isEmpty() && $this->scorer->isDuplicate($score)) {
                        $pairs[] = new DetectedPair($a, $b, $score);
                    }
                }
            }
        }

        usort($pairs, fn (DetectedPair $x, DetectedPair $y) => [$y->score->score, $x->a, $x->b] <=> [$x->score->score, $y->a, $y->b]);

        return $pairs;
    }

    /** @return list<string> */
    private function bucketKeys(LeadProfile $profile): array
    {
        $keys = [];
        foreach ($profile->phones as $phone) {
            $keys[] = 'p:'.$phone;
        }
        foreach ($profile->emails as $email) {
            $keys[] = 'e:'.$email;
        }
        foreach ($profile->domains as $domain) {
            $keys[] = 'd:'.$domain;
        }
        foreach ($profile->companies as $company) {
            foreach ($company->tokens as $token) {
                $keys[] = 'c:'.substr($token, 0, 2);
            }
        }

        return array_values(array_unique($keys));
    }
}
