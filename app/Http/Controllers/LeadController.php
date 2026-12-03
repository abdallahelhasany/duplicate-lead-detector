<?php

namespace App\Http\Controllers;

use App\Models\DuplicatePair;
use App\Models\Lead;
use App\Models\MergeLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $query = Lead::query()->orderBy('id');

        if (in_array($request->query('status'), [Lead::ACTIVE, Lead::MERGED], true)) {
            $query->where('status', $request->query('status'));
        }
        if (filled($request->query('source'))) {
            $query->where('source', $request->query('source'));
        }
        if (filled($term = $request->query('q'))) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $term).'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('company', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like));
        }

        return view('leads.index', [
            'leads' => $query->with('mergedInto')->paginate(25)->withQueryString(),
            'sources' => Lead::query()->distinct()->orderBy('source')->pluck('source'),
        ]);
    }

    public function show(Lead $lead): View
    {
        $lead->load(['aliases.fromLead', 'mergedInto', 'absorbed']);

        return view('leads.show', [
            'lead' => $lead,
            'pairs' => DuplicatePair::query()->with(['leadA', 'leadB'])
                ->where(fn ($q) => $q->where('lead_a_id', $lead->id)->orWhere('lead_b_id', $lead->id))
                ->orderByDesc('score')->get(),
            'merges' => MergeLog::query()->with(['survivor', 'loser', 'user'])
                ->where(fn ($q) => $q->where('survivor_id', $lead->id)->orWhere('loser_id', $lead->id))
                ->latest()->get(),
        ]);
    }
}
