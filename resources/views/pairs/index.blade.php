@extends('layouts.app')
@section('title', 'Review queue')
@section('content')
    <div class="page-head">
        <div>
            <h1>Review queue</h1>
            <p>Confirm a merge or reject the pair. Rejected pairs are never proposed again.</p>
        </div>
        <div class="actions">
            @foreach (['pending' => 'Pending', 'confirmed' => 'Merged', 'rejected' => 'Rejected'] as $key => $label)
                <a class="btn {{ $status === $key ? '' : 'btn-secondary' }} btn-sm" href="{{ route('pairs.index', ['status' => $key]) }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
            @endforeach
        </div>
    </div>

    <div class="card table-card">
        <table>
            <thead><tr><th>Score</th><th>Lead A</th><th>Lead B</th><th>Why</th><th></th></tr></thead>
            <tbody>
            @forelse ($pairs as $pair)
                <tr>
                    <td>@include('partials.score', ['score' => $pair->score])</td>
                    <td>@include('partials.lead-line', ['lead' => $pair->leadA])<div class="muted small">{{ $pair->leadA->source }}</div></td>
                    <td>@include('partials.lead-line', ['lead' => $pair->leadB])<div class="muted small">{{ $pair->leadB->source }}</div></td>
                    <td>@include('partials.reasons-inline', ['reasons' => $pair->reasons])</td>
                    <td><a class="btn btn-secondary btn-sm" href="{{ route('pairs.show', $pair) }}">{{ $pair->isPending() ? 'Review' : 'View' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty">Nothing here.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $pairs->links() }}</div>
@endsection
