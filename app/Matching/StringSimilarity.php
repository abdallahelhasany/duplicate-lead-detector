<?php

namespace App\Matching;

final class StringSimilarity
{
    /** 1 minus the normalised edit distance: 1.0 identical, 0.0 nothing shared. */
    public static function ratio(string $a, string $b): float
    {
        if ($a === $b) {
            return 1.0;
        }

        $longest = max(strlen($a), strlen($b));
        if ($longest === 0) {
            return 0.0;
        }

        return 1 - levenshtein($a, $b) / $longest;
    }

    /**
     * Order-independent comparison of two token lists: every token is matched
     * to its closest counterpart on the other side, averaged in both
     * directions, so a missing or extra word costs its share and nothing more.
     *
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    public static function tokenSet(array $a, array $b): float
    {
        if ($a === [] || $b === []) {
            return 0.0;
        }

        return (self::directional($a, $b) + self::directional($b, $a)) / 2;
    }

    /**
     * @param  list<string>  $from
     * @param  list<string>  $to
     */
    private static function directional(array $from, array $to): float
    {
        $total = 0.0;
        foreach ($from as $token) {
            $best = 0.0;
            foreach ($to as $other) {
                $best = max($best, self::ratio($token, $other));
            }
            $total += $best;
        }

        return $total / count($from);
    }

    /**
     * The better of whole-string and token-set similarity of two token lists.
     *
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    public static function names(array $a, array $b): float
    {
        return max(
            self::ratio(implode(' ', $a), implode(' ', $b)),
            self::tokenSet($a, $b),
        );
    }
}
