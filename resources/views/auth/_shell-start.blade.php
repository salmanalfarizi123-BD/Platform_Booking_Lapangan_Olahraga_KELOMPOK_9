<div class="text-center">
    <a href="{{ route('home') }}" class="inline-grid h-14 w-14 place-items-center rounded-2xl bg-court" aria-label="PlayField, beranda">
        <x-logo class="h-8 w-8 text-white" />
    </a>
    <h1 class="mt-5 text-2xl font-bold tracking-tight">{{ $heading }}</h1>
    @isset($sub)<p class="mt-2 text-sm text-ink/60">{{ $sub }}</p>@endisset
</div>
