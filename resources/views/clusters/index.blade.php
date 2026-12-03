@extends('layouts.app')
@section('title', 'Clusters')
@section('content')
    <div class="page-head">
        <div>
            <h1>Duplicate clusters</h1>
            <p>Leads linked by open proposals, grouped so each lead appears once.</p>
        </div>
    </div>

    @forelse ($clusters as $cluster)
        <div class="card cluster">
            <div class="cluster-head">
                <h2 style="margin:0">Cluster of {{ $cluster['leads']->count() }} leads</h2>
                @include('partials.score', ['score' => $cluster['top_score']])
            </div>
            <div class="members">
                @foreach ($cluster['leads'] as $lead)
                    <div class="member">
                        <div class="who-line">@include('partials.lead-line', ['lead' => $lead]) <span class="badge">{{ $lead->source }}</span></div>
                        <div class="muted small" dir="auto">
                            {{ collect([$lead->company, $lead->email, $lead->phone])->filter()->implode('  ·  ') }}
                        </div>
                    </div>
                @endforeach
            </div>
            @foreach ($cluster['pairs'] as $pair)
                <div class="pair-row">
                    @include('partials.score', ['score' => $pair->score])
                    <span class="reasons-inline">@include('partials.reasons-inline', ['reasons' => $pair->reasons])</span>
                    <span class="small muted" dir="auto">#{{ $pair->lead_a_id }} and #{{ $pair->lead_b_id }}</span>
                    <a class="btn btn-secondary btn-sm" href="{{ route('pairs.show', $pair) }}">Review</a>
                </div>
            @endforeach
        </div>
    @empty
        <div class="empty">No open duplicate clusters.</div>
    @endforelse
@endsection
