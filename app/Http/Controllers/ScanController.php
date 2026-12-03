<?php

namespace App\Http\Controllers;

use App\Actions\ScanCsv;
use App\Http\Requests\ScanRequest;
use App\Models\DuplicatePair;
use App\Models\Lead;
use App\Models\ScanRun;
use App\Services\DuplicateDetector;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ScanController extends Controller
{
    public function create(): View
    {
        return view('scan.create', [
            'runs' => ScanRun::query()->with('user')->latest()->limit(8)->get(),
        ]);
    }

    public function store(ScanRequest $request, ScanCsv $scan): RedirectResponse
    {
        $run = $scan->handle($request->csvText(), trim($request->validated('source')), $request->user());

        return redirect()->route('scan.show', $run);
    }

    public function rescan(DuplicateDetector $detector): RedirectResponse
    {
        Gate::authorize('create', Lead::class);

        $found = $detector->detect();

        return redirect()->route('pairs.index')->with('status', $found === 0
            ? 'Scan finished. No new duplicate pairs.'
            : "Scan finished. {$found} new duplicate pair".($found === 1 ? '' : 's').' to review.');
    }

    public function show(ScanRun $run): View
    {
        $ids = $run->leads()->pluck('id');
        $pairs = DuplicatePair::query()->with(['leadA', 'leadB'])
            ->where(fn ($q) => $q->whereIn('lead_a_id', $ids)->orWhereIn('lead_b_id', $ids))
            ->orderByDesc('score')->get();

        return view('scan.show', ['run' => $run->load('user'), 'pairs' => $pairs, 'newIds' => $ids->flip()]);
    }
}
