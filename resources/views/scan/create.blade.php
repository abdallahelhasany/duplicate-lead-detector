@extends('layouts.app')
@section('title', 'Scan a CSV')
@section('content')
    <div class="page-head">
        <div>
            <h1>Scan a CSV</h1>
            <p>Paste or upload a lead list. Rows are saved under the source label and checked against every lead you already have.</p>
        </div>
    </div>

    @can('create', App\Models\Lead::class)
        <div class="card">
            <form method="post" action="{{ route('scan.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="field">
                    <label for="source">Source label</label>
                    <input id="source" type="text" name="source" value="{{ old('source') }}" maxlength="64" placeholder="Trade show, Facebook ads, CRM export" required>
                    @error('source')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="csv">Paste CSV</label>
                    <textarea id="csv" name="csv" placeholder="name,company,email,phone&#10;Ahmed Hassan,Al Nour Technology LLC,ahmed@nourtech.com,+20 100 123 4567">{{ old('csv') }}</textarea>
                    <div class="hint">First row is the header: name, company, email, phone (Arabic headings work too). Comma, semicolon or tab separated.</div>
                    @error('csv')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="file">Or upload a file</label>
                    <input id="file" type="file" name="file" accept=".csv,.txt">
                    @error('file')<div class="error">{{ $message }}</div>@enderror
                </div>
                <button class="btn" type="submit">Import and scan</button>
            </form>
        </div>
    @else
        <div class="alert">Your account can view results but not import leads.</div>
    @endcan

    <div class="card">
        <h2>Recent scans</h2>
        @forelse ($runs as $run)
            <div class="pair-row">
                <a href="{{ route('scan.show', $run) }}">{{ $run->source }}</a>
                <span class="muted small">{{ $run->leads_created }} leads, {{ $run->pairs_found }} new pairs, {{ $run->created_at->diffForHumans() }}{{ $run->user ? ' by '.$run->user->name : '' }}</span>
            </div>
        @empty
            <p class="muted">No scans yet.</p>
        @endforelse
    </div>
@endsection
