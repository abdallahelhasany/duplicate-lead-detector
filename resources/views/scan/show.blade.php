@extends('layouts.app')
@section('title', 'Scan result')
@section('content')
    <div class="page-head">
        <div>
            <h1>Scan of {{ $run->source }}</h1>
            <p>{{ $run->leads_created }} leads imported, {{ $run->rows_skipped }} rows skipped, {{ $run->pairs_found }} new duplicate pairs.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('scan.create') }}">Scan another</a>
    </div>

    @if ($run->skipped)
        <div class="card">
            <h2>Skipped rows</h2>
            @foreach ($run->skipped as $row)
                <div class="pair-row" style="border-top:0"><span class="badge badge-warn">line {{ $row['line'] }}</span><span>{{ $row['message'] }}</span></div>
            @endforeach
        </div>
    @endif

    <div class="card table-card">
        <table>
            <thead><tr><th>Score</th><th>Lead A</th><th>Lead B</th><th>Why</th><th></th></tr></thead>
            <tbody>
            @forelse ($pairs as $pair)
                <tr>
                    <td>@include('partials.score', ['score' => $pair->score])</td>
                    <td>@include('partials.lead-line', ['lead' => $pair->leadA]) @if ($newIds->has($pair->lead_a_id)) <span class="badge badge-brand">new</span> @endif<div class="muted small">{{ $pair->leadA->source }}</div></td>
                    <td>@include('partials.lead-line', ['lead' => $pair->leadB]) @if ($newIds->has($pair->lead_b_id)) <span class="badge badge-brand">new</span> @endif<div class="muted small">{{ $pair->leadB->source }}</div></td>
                    <td>@include('partials.reasons-inline', ['reasons' => $pair->reasons])</td>
                    <td><a class="btn btn-secondary btn-sm" href="{{ route('pairs.show', $pair) }}">Review</a></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty">No duplicates found for these leads.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
