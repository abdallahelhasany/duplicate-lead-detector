<?php

namespace App\Services;

use App\Matching\ClusterBuilder;
use App\Models\DuplicatePair;
use App\Models\Lead;
use Illuminate\Support\Collection;

/**
 * Builds the cluster list from open proposals: leads linked by pending pairs
 * form one cluster, and a lead belongs to exactly one.
 */
class ClusterService
{
    public function __construct(private readonly ClusterBuilder $builder) {}

    /**
     * @return Collection<int, array{id: int, leads: Collection<int, Lead>, pairs: Collection<int, DuplicatePair>, top_score: float}>
     */
    public function open(): Collection
    {
        $pairs = DuplicatePair::query()
            ->where('status', DuplicatePair::PENDING)
            ->whereHas('leadA', fn ($q) => $q->active())
            ->whereHas('leadB', fn ($q) => $q->active())
            ->orderByDesc('score')
            ->get();

        $clusters = $this->builder->build($pairs->map(fn ($p) => [$p->lead_a_id, $p->lead_b_id])->all());
        $leads = Lead::query()->with('aliases')->whereIn('id', array_merge([], ...$clusters))->get()->keyBy('id');

        return collect($clusters)->map(function (array $members) use ($pairs, $leads) {
            $clusterPairs = $pairs->filter(fn ($p) => in_array($p->lead_a_id, $members, true))->values();

            return [
                'id' => $members[0],
                'leads' => collect($members)->map(fn ($id) => $leads[$id]),
                'pairs' => $clusterPairs,
                'top_score' => (float) $clusterPairs->max('score'),
            ];
        })->sortByDesc('top_score')->values();
    }
}
