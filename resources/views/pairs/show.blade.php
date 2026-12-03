@extends('layouts.app')
@section('title', 'Pair #'.$pair->id)
@section('content')
    <div class="page-head">
        <div>
            <h1>Pair #{{ $pair->id }}</h1>
            <p>
                @include('partials.score', ['score' => $pair->score])
                <span class="badge {{ ['pending' => 'badge-warn', 'confirmed' => 'badge-ok', 'rejected' => 'badge-danger'][$pair->status] }}">{{ $pair->status === 'confirmed' ? 'merged' : $pair->status }}</span>
            </p>
        </div>
        <a class="btn btn-quiet" href="{{ route('pairs.index') }}">Back to queue</a>
    </div>

    @if ($errors->any() && ! $errors->has('pair'))
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-2">
        @foreach ([$pair->leadA, $pair->leadB] as $lead)
            <div class="card lead-card {{ $lead->isMerged() ? 'merged' : '' }} {{ $pair->mergeLog?->survivor_id === $lead->id ? 'survivor' : '' }}">
                <h2><a href="{{ route('leads.show', $lead) }}" dir="auto">{{ $lead->label() }}</a>
                    @if ($lead->isMerged()) <span class="badge badge-warn">merged</span> @endif
                    @if ($pair->mergeLog?->survivor_id === $lead->id) <span class="badge badge-ok">survivor</span> @endif
                </h2>
                <dl class="fields">
                    <dt>Source</dt><dd>{{ $lead->source }}</dd>
                    <dt>Name</dt><dd dir="auto">{{ $lead->name ?? '-' }}</dd>
                    <dt>Company</dt><dd dir="auto">{{ $lead->company ?? '-' }}</dd>
                    <dt>Email</dt><dd>{{ $lead->email ?? '-' }}</dd>
                    <dt>Phone</dt><dd dir="auto">{{ $lead->phone ?? '-' }}@if ($lead->phone_key) <span class="muted small">(normalised {{ $lead->phone_key }})</span>@endif</dd>
                    @if ($lead->aliases->isNotEmpty())
                        <dt>Also known as</dt>
                        <dd dir="auto">{{ $lead->aliases->map(fn ($a) => $a->kind.': '.$a->value)->implode(', ') }}</dd>
                    @endif
                </dl>
            </div>
        @endforeach
    </div>

    <div class="card">
        <h2>Why these were matched</h2>
        @include('partials.reasons', ['reasons' => $pair->reasons])
    </div>

    @if ($pair->mergeLog)
        <div class="card">
            <h2>Merge record</h2>
            <p class="muted">Merged by {{ $pair->mergeLog->user?->name ?? 'system' }} on {{ $pair->mergeLog->created_at->format('j M Y, H:i') }}. Survivor: <a href="{{ route('leads.show', $pair->mergeLog->survivor_id) }}">#{{ $pair->mergeLog->survivor_id }}</a>.</p>
        </div>
    @elseif ($pair->status === 'rejected')
        <div class="card">
            <h2>Rejected</h2>
            <p class="muted">By {{ $pair->decider?->name ?? 'system' }}{{ $pair->decided_at ? ' on '.$pair->decided_at->format('j M Y, H:i') : '' }}.@if ($pair->note) Note: {{ $pair->note }}@endif</p>
        </div>
    @endif

    @can('merge', $pair)
        @if ($pair->isPending())
            <div class="card">
                <h2>Decide</h2>
                <p class="muted">Merging keeps one lead as the survivor. Fields the survivor lacks are filled from the other lead, differing values are kept as aliases, and the other lead stays visible as merged.</p>
                <div class="actions">
                    @foreach ([$pair->leadA, $pair->leadB] as $lead)
                        <form method="post" action="{{ route('pairs.merge', $pair) }}">
                            @csrf
                            <input type="hidden" name="survivor_id" value="{{ $lead->id }}">
                            <button class="btn {{ $suggested->id === $lead->id ? '' : 'btn-secondary' }}" type="submit">Keep #{{ $lead->id }} and merge the other into it</button>
                        </form>
                    @endforeach
                </div>
                <p class="hint">The more complete lead (#{{ $suggested->id }}) is suggested as survivor.</p>
            </div>
        @endif
    @endcan

    @can('reject', $pair)
        @if ($pair->isPending())
            <div class="card">
                <h2>Not the same lead</h2>
                <form method="post" action="{{ route('pairs.reject', $pair) }}">
                    @csrf
                    <div class="field">
                        <label for="note">Note (optional)</label>
                        <input id="note" type="text" name="note" maxlength="500" placeholder="Why these are different companies or people">
                        @error('note')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-danger" type="submit">Reject pair</button>
                </form>
            </div>
        @endif
    @endcan
@endsection
