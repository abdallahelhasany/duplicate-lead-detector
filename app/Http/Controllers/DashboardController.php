<?php

namespace App\Http\Controllers;

use App\Models\DuplicatePair;
use App\Models\Lead;
use App\Models\MergeLog;
use App\Services\ClusterService;
use App\Services\SourceStats;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(SourceStats $stats, ClusterService $clusters): View
    {
        return view('dashboard', [
            'totals' => [
                'active' => Lead::query()->active()->count(),
                'merged' => Lead::query()->where('status', Lead::MERGED)->count(),
                'pending' => DuplicatePair::query()->where('status', DuplicatePair::PENDING)->count(),
                'rejected' => DuplicatePair::query()->where('status', DuplicatePair::REJECTED)->count(),
                'clusters' => $clusters->open()->count(),
            ],
            'sources' => $stats->bySource(),
            'recent' => MergeLog::query()->with(['survivor', 'loser', 'user'])->latest()->limit(5)->get(),
        ]);
    }
}
