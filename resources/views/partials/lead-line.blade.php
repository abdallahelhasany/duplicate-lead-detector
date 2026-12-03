<a href="{{ route('leads.show', $lead) }}" dir="auto">{{ $lead->label() }}</a>
@if ($lead->isMerged()) <span class="badge badge-warn">merged</span> @endif
