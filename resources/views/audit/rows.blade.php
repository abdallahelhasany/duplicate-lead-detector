@foreach ($logs as $log)
    <div class="pair-row">
        <span class="muted small" style="min-width:130px">{{ $log->created_at->format('j M Y, H:i') }}</span>
        <span style="flex:1;min-width:260px">
            {{ $log->user?->name ?? 'system' }} merged
            <a href="{{ route('leads.show', $log->loser_id) }}" dir="auto">{{ $log->loser?->label() }}</a>
            into
            <a href="{{ route('leads.show', $log->survivor_id) }}" dir="auto">{{ $log->survivor?->label() }}</a>
            <div style="margin-top:4px">@include('partials.reasons-inline', ['reasons' => $log->signals])</div>
            @if (! empty($log->folded['filled']) || ! empty($log->folded['aliases']))
                <div class="muted small" dir="auto" style="margin-top:4px">
                    @foreach ($log->folded['filled'] ?? [] as $field => $value) Filled {{ $field }}: {{ $value }}. @endforeach
                    @foreach ($log->folded['aliases'] ?? [] as $alias) Kept {{ $alias['kind'] }}: {{ $alias['value'] }}. @endforeach
                </div>
            @endif
        </span>
        @include('partials.score', ['score' => $log->score])
    </div>
@endforeach
