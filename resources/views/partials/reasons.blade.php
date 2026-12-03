<ul class="reasons">
    @foreach ($reasons as $reason)
        <li>
            <span>
                <strong>{{ $reason['label'] }}</strong>
                @if (! empty($reason['similarity']))
                    <span class="badge badge-brand">similarity {{ number_format($reason['similarity'], 2) }}</span>
                @endif
                <div class="detail" dir="auto">{{ $reason['detail'] }}</div>
            </span>
            <span class="w">+{{ number_format($reason['weight'], 2) }}</span>
        </li>
    @endforeach
</ul>
