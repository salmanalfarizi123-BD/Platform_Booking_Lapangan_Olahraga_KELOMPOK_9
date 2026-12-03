@props(['value' => 0, 'count' => null])
<span class="inline-flex items-center gap-1 text-sm" {{ $attributes }}>
    <svg class="h-4 w-4 text-sun" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7L10 1.5z"/></svg>
    @if ($value)
        <span class="font-semibold">{{ number_format($value, 1) }}</span>
        @if ($count !== null)<span class="text-slate-500">({{ $count }})</span>@endif
    @else
        <span class="text-slate-500">Baru</span>
    @endif
</span>
