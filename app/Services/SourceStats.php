<?php

namespace App\Services;

use App\Models\DuplicatePair;
use App\Models\Lead;
use Illuminate\Support\Collection;

/** How many duplicates each lead source contributes. */
class SourceStats
{
    /**
     * A lead counts as a duplicate when it is the later-created member of a
     * pending pair, or it has been merged away. The earlier member is the
     * original, so the count is the number of surplus records.
     *
     * @return Collection<int, array{source: string, leads: int, duplicates: int, merged: int, rate: float}>
     */
    public function bySource(): Collection
    {
        $pairs = DuplicatePair::query()
            ->where('status', DuplicatePair::PENDING)
            ->get(['lead_a_id', 'lead_b_id']);

        $flagged = [];
        foreach ($pairs as $pair) {
            $flagged[max($pair->lead_a_id, $pair->lead_b_id)] = true;
        }

        $leads = Lead::query()->get(['id', 'source', 'status']);

        return $leads->groupBy('source')->map(function (Collection $group, string $source) use ($flagged) {
            $duplicates = $group->filter(fn (Lead $l) => isset($flagged[$l->id]) || $l->isMerged())->count();
            $total = $group->count();

            return [
                'source' => $source,
                'leads' => $total,
                'duplicates' => $duplicates,
                'merged' => $group->filter->isMerged()->count(),
                'rate' => $total === 0 ? 0.0 : round($duplicates / $total * 100, 1),
            ];
        })->sortByDesc('duplicates')->values();
    }
}
