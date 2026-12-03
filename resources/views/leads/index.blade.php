@extends('layouts.app')
@section('title', 'Leads')
@section('content')
    <div class="page-head">
        <div>
            <h1>Leads</h1>
            <p>Every lead, including the ones merged into another.</p>
        </div>
    </div>
    <form class="filters" method="get" action="{{ route('leads.index') }}">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, company, email, phone" aria-label="Search">
        <select name="source" aria-label="Source">
            <option value="">All sources</option>
            @foreach ($sources as $source)
                <option value="{{ $source }}" @selected(request('source') === $source)>{{ $source }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status">
            <option value="">Any status</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="merged" @selected(request('status') === 'merged')>Merged</option>
        </select>
        <button class="btn btn-secondary" type="submit">Filter</button>
    </form>
    <div class="card table-card">
        <table>
            <thead><tr><th>#</th><th>Name</th><th>Company</th><th>Email</th><th>Phone</th><th>Source</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($leads as $lead)
                <tr>
                    <td class="muted">{{ $lead->id }}</td>
                    <td><a href="{{ route('leads.show', $lead) }}" dir="auto">{{ $lead->name ?? '-' }}</a></td>
                    <td dir="auto">{{ $lead->company ?? '-' }}</td>
                    <td>{{ $lead->email ?? '-' }}</td>
                    <td dir="auto" class="num-cell" style="text-align:left">{{ $lead->phone ?? '-' }}</td>
                    <td>{{ $lead->source }}</td>
                    <td>@if ($lead->isMerged()) <span class="badge badge-warn">merged into #{{ $lead->merged_into_id }}</span> @else <span class="badge badge-ok">active</span> @endif</td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty">No leads match.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $leads->links() }}</div>
@endsection
