@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="page-head">
        <div>
            <h1>Dashboard</h1>
            <p>Duplicates found across your lead sources, and what is waiting for review.</p>
        </div>
        @can('create', App\Models\Lead::class)
            <div class="actions">
                <form method="post" action="{{ route('scan.rescan') }}">@csrf<button class="btn btn-secondary" type="submit">Rescan all leads</button></form>
                <a class="btn" href="{{ route('scan.create') }}">Scan a CSV</a>
            </div>
        @endcan
    </div>

    <div class="grid grid-5">
        <div class="card stat"><div class="num">{{ $totals['active'] }}</div><div class="label">Active leads</div></div>
        <div class="card stat"><div class="num">{{ $totals['clusters'] }}</div><div class="label">Open clusters</div></div>
        <div class="card stat"><div class="num">{{ $totals['pending'] }}</div><div class="label">Pairs to review</div></div>
        <div class="card stat"><div class="num">{{ $totals['merged'] }}</div><div class="label">Merged leads</div></div>
        <div class="card stat"><div class="num">{{ $totals['rejected'] }}</div><div class="label">Rejected pairs</div></div>
    </div>

    <div class="card table-card" style="margin-top:16px">
        <div class="card-head">
            <h2>Duplicates per source</h2>
            <p class="muted small">A lead counts as a duplicate when a lead created before it already matches, or when it was merged away. The first lead of a group is the original and is not counted.</p>
        </div>
        <table>
            <thead><tr><th>Source</th><th class="num-cell">Leads</th><th class="num-cell">Duplicates</th><th class="num-cell">Merged</th><th class="num-cell">Duplicate rate</th></tr></thead>
            <tbody>
            @forelse ($sources as $row)
                <tr>
                    <td><a href="{{ route('leads.index', ['source' => $row['source']]) }}">{{ $row['source'] }}</a></td>
                    <td class="num-cell">{{ $row['leads'] }}</td>
                    <td class="num-cell">{{ $row['duplicates'] }}</td>
                    <td class="num-cell">{{ $row['merged'] }}</td>
                    <td class="num-cell">{{ number_format($row['rate'], 1) }}%</td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty">No leads yet. Scan a CSV to get started.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="card" style="margin-top:16px">
        <h2>Recent merges</h2>
        @forelse ($recent as $log)
            <div class="pair-row">
                <span>@include('partials.lead-line', ['lead' => $log->loser]) merged into @include('partials.lead-line', ['lead' => $log->survivor])</span>
                <span class="muted small">by {{ $log->user?->name ?? 'system' }}, {{ $log->created_at->diffForHumans() }}</span>
            </div>
        @empty
            <p class="muted">Nothing merged yet.</p>
        @endforelse
    </div>
@endsection
