<?php

namespace App\Http\Controllers;

use App\Actions\MergeLeads;
use App\Actions\RejectPair;
use App\Exceptions\PairStateException;
use App\Http\Requests\MergePairRequest;
use App\Http\Requests\RejectPairRequest;
use App\Models\DuplicatePair;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PairController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), [DuplicatePair::PENDING, DuplicatePair::CONFIRMED, DuplicatePair::REJECTED], true)
            ? $request->query('status')
            : DuplicatePair::PENDING;

        $pairs = DuplicatePair::query()
            ->with(['leadA', 'leadB'])
            ->where('status', $status)
            ->orderByDesc('score')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('pairs.index', [
            'pairs' => $pairs,
            'status' => $status,
            'counts' => DuplicatePair::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(DuplicatePair $pair): View
    {
        $pair->load(['leadA.aliases', 'leadB.aliases', 'decider', 'mergeLog.user']);
        $suggested = $pair->leadA->completeness() >= $pair->leadB->completeness() ? $pair->leadA : $pair->leadB;

        return view('pairs.show', ['pair' => $pair, 'suggested' => $suggested]);
    }

    public function merge(MergePairRequest $request, DuplicatePair $pair, MergeLeads $merge): RedirectResponse
    {
        try {
            $log = $merge->handle($pair, (int) $request->validated('survivor_id'), $request->user());
        } catch (PairStateException $e) {
            return back()->withErrors(['pair' => $e->getMessage()]);
        }

        return redirect()->route('leads.show', $log->survivor_id)
            ->with('status', 'Merged. The other lead is kept and marked as merged into this one.');
    }

    public function reject(RejectPairRequest $request, DuplicatePair $pair, RejectPair $reject): RedirectResponse
    {
        try {
            $reject->handle($pair, $request->user(), $request->validated('note'));
        } catch (PairStateException $e) {
            return back()->withErrors(['pair' => $e->getMessage()]);
        }

        return redirect()->route('pairs.index')->with('status', 'Pair rejected. It will not be proposed again.');
    }
}
