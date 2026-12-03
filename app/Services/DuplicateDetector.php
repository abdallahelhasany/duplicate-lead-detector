<?php

namespace App\Services;

use App\Matching\DuplicateFinder;
use App\Models\DuplicatePair;
use App\Models\Lead;

/**
 * Runs the matcher over stored leads and records new proposals. A pair that
 * already has a row, pending, confirmed or rejected, is never proposed again.
 */
class DuplicateDetector
{
    public function __construct(
        private readonly LeadProfiler $profiler,
        private readonly DuplicateFinder $finder,
    ) {}

    /**
     * @param  list<int>|null  $focus  limit to pairs involving these leads; null scans everything
     * @return int number of new pending pairs
     */
    public function detect(?array $focus = null): int
    {
        $profiles = Lead::query()->active()->with('aliases')->get()
            ->map(fn (Lead $lead) => $this->profiler->profile($lead))
            ->all();

        $known = DuplicatePair::query()->get(['lead_a_id', 'lead_b_id'])
            ->mapWithKeys(fn (DuplicatePair $p) => [$p->lead_a_id.'-'.$p->lead_b_id => true]);

        $created = 0;
        foreach ($this->finder->find($profiles, $focus) as $pair) {
            if ($known->has($pair->key())) {
                continue;
            }

            DuplicatePair::create([
                'lead_a_id' => $pair->a,
                'lead_b_id' => $pair->b,
                'score' => $pair->score->score,
                'reasons' => $pair->score->reasons,
                'status' => DuplicatePair::PENDING,
            ]);
            $created++;
        }

        return $created;
    }
}
