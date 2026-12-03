@extends('layouts.app')
@section('title', 'Audit')
@section('content')
    <div class="page-head">
        <div>
            <h1>Merge audit</h1>
            <p>Who merged what, when, and on which signals.</p>
        </div>
    </div>
    <div class="card">
        @forelse ($logs as $log)
            @include('audit.rows', ['logs' => [$log]])
        @empty
            <p class="muted">No merges yet.</p>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $logs->links() }}</div>
@endsection
