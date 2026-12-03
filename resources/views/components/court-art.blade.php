@props(['sport' => 'futsal'])
<svg viewBox="0 0 200 120" preserveAspectRatio="xMidYMid slice" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" aria-hidden="true" {{ $attributes }}>
    @if ($sport === 'badminton')
        <rect x="30" y="10" width="140" height="100" />
        <line x1="30" y1="22" x2="170" y2="22" />
        <line x1="30" y1="98" x2="170" y2="98" />
        <line x1="36" y1="10" x2="36" y2="110" />
        <line x1="164" y1="10" x2="164" y2="110" />
        <line x1="64" y1="10" x2="64" y2="110" />
        <line x1="136" y1="10" x2="136" y2="110" />
        <line x1="30" y1="60" x2="64" y2="60" />
        <line x1="136" y1="60" x2="170" y2="60" />
        <line x1="100" y1="6" x2="100" y2="114" stroke-dasharray="2 3" />
    @else
        <rect x="10" y="12" width="180" height="96" rx="2" />
        <line x1="100" y1="12" x2="100" y2="108" />
        <circle cx="100" cy="60" r="14" />
        <path d="M10 34 A26 26 0 0 1 10 86" />
        <path d="M190 34 A26 26 0 0 0 190 86" />
        <circle cx="38" cy="60" r="1.2" fill="currentColor" />
        <circle cx="162" cy="60" r="1.2" fill="currentColor" />
    @endif
</svg>
