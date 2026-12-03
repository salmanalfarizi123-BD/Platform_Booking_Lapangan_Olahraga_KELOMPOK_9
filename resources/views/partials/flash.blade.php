@php($formErrorKeys = ['booking', 'venue', 'court', 'user', 'voucher', 'review'])
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    @if (session('success'))
        <div class="mt-4 rounded-lg border border-turf-200 bg-turf-50 px-4 py-3 text-sm text-turf-900" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ session('error') }}</div>
    @endif
    @foreach ($formErrorKeys as $key)
        @if ($errors->has($key))
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errors->first($key) }}</div>
        @endif
    @endforeach
</div>
