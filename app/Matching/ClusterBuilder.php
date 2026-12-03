<?php

namespace App\Matching;

/**
 * Groups pairs into clusters (connected components), so a lead that appears
 * in several pairs belongs to exactly one cluster.
 */
final class ClusterBuilder
{
    /**
     * @param  list<array{0: int, 1: int}>  $pairs
     * @return list<list<int>> clusters of two or more lead ids, each sorted, ordered by first id
     */
    public function build(array $pairs): array
    {
        $parent = [];

        $find = function (int $x) use (&$parent, &$find): int {
            if (! isset($parent[$x])) {
                $parent[$x] = $x;
            }
            if ($parent[$x] !== $x) {
                $parent[$x] = $find($parent[$x]);
            }

            return $parent[$x];
        };

        foreach ($pairs as [$a, $b]) {
            $rootA = $find($a);
            $rootB = $find($b);
            if ($rootA !== $rootB) {
                $parent[max($rootA, $rootB)] = min($rootA, $rootB);
            }
        }

        $groups = [];
        foreach (array_keys($parent) as $id) {
            $groups[$find($id)][] = $id;
        }

        $clusters = [];
        foreach ($groups as $members) {
            sort($members);
            if (count($members) > 1) {
                $clusters[] = $members;
            }
        }
        usort($clusters, fn (array $x, array $y) => $x[0] <=> $y[0]);

        return $clusters;
    }
}
