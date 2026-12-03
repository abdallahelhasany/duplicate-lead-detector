<span class="tag-list">
    @foreach ($reasons as $reason)
        <span class="badge badge-brand">{{ $reason['label'] }}@if (! empty($reason['similarity'])) {{ number_format($reason['similarity'], 2) }}@endif</span>
    @endforeach
</span>
