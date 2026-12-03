@extends('layouts.app')
@section('title', $lead->label())
@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $lead->label() }}</h1>
            <p>Lead #{{ $lead->id }} from {{ $lead->source }}
                @if ($lead->isMerged()) <span class="badge badge-warn">merged</span> @else <span class="badge badge-ok">active</span> @endif
            </p>
        </div>
        <a class="btn btn-quiet" href="{{ route('leads.index') }}">All leads</a>
    </div>

    @if ($lead->isMerged())
        <div class="merged-note" style="margin-bottom:16px">
            This lead was merged into <a href="{{ route('leads.show', $lead->mergedInto) }}" dir="auto">{{ $lead->mergedInto->label() }}</a>
            on {{ $lead->merged_at?->format('j M Y, H:i') }}. It is kept here for the record.
        </div>
    @endif

    <div class="grid grid-2">
        <div class="card">
            <h2>Details</h2>
            <dl class="fields">
                <dt>Name</dt><dd dir="auto">{{ $lead->name ?? '-' }}</dd>
                <dt>Company</dt><dd dir="auto">{{ $lead->company ?? '-' }}</dd>
                <dt>Email</dt><dd>{{ $lead->email ?? '-' }}</dd>
                <dt>Phone</dt><dd dir="auto">{{ $lead->phone ?? '-' }}</dd>
                <dt>Phone key</dt><dd>{{ $lead->phone_key ?? '-' }}</dd>
                <dt>Email key</dt><dd>{{ $lead->email_key ?? '-' }}</dd>
                <dt>Company key</dt><dd>{{ $lead->company_key ?? '-' }}</dd>
            </dl>
        </div>
        <div class="card">
            <h2>Folded in from merged leads</h2>
            @forelse ($lead->aliases as $alias)
                <div class="pair-row" style="border-top:0">
                    <span class="badge">{{ $alias->kind }}</span>
                    <span dir="auto">{{ $alias->value }}</span>
                    @if ($alias->fromLead) <a class="small" href="{{ route('leads.show', $alias->fromLead) }}">from #{{ $alias->from_lead_id }}</a> @endif
                </div>
            @empty
                <p class="muted">Nothing folded in.</p>
            @endforelse
            @if ($lead->absorbed->isNotEmpty())
                <h3 style="margin-top:16px">Merged into this lead</h3>
                @foreach ($lead->absorbed as $other)
                    <div>@include('partials.lead-line', ['lead' => $other])</div>
                @endforeach
            @endif
        </div>
    </div>

    <div class="card">
        <h2>Duplicate proposals</h2>
        @forelse ($pairs as $pair)
            @php($other = $pair->lead_a_id === $lead->id ? $pair->leadB : $pair->leadA)
            <div class="pair-row">
                @include('partials.score', ['score' => $pair->score])
                <span>with @include('partials.lead-line', ['lead' => $other])</span>
                <span class="reasons-inline">@include('partials.reasons-inline', ['reasons' => $pair->reasons])</span>
                <span class="badge">{{ $pair->status === 'confirmed' ? 'merged' : $pair->status }}</span>
                <a class="btn btn-secondary btn-sm" href="{{ route('pairs.show', $pair) }}">Open</a>
            </div>
        @empty
            <p class="muted">No proposals involve this lead.</p>
        @endforelse
    </div>

    @if ($merges->isNotEmpty())
        <div class="card">
            <h2>Merge history</h2>
            @include('audit.rows', ['logs' => $merges])
        </div>
    @endif
@endsection
