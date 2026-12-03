@extends('layouts.app')
@section('title', 'Notifikasi – PlayField')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-10">
    <div class="flex items-center justify-between">
        <h1 class="text-3xl font-extrabold">Notifikasi</h1>
        <form method="POST" action="{{ route('notifications.readall') }}">@csrf<button class="link text-sm">Tandai semua dibaca</button></form>
    </div>
    <ul class="mt-6 space-y-3">
        @forelse ($notifications as $n)
            <li>
                <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf
                    <button class="card w-full p-4 text-left hover:border-turf-500 {{ $n->read_at ? 'opacity-70' : 'border-turf-500' }}">
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-semibold">{{ $n->data['title'] ?? 'Notifikasi' }}</p>
                            <span class="text-xs text-slate-500">{{ $n->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-600">{{ $n->data['message'] ?? '' }} <span class="text-slate-400">({{ $n->data['code'] ?? '' }})</span></p>
                    </button>
                </form>
            </li>
        @empty
            <li class="rounded-xl border border-dashed border-line p-12 text-center text-slate-500">Belum ada notifikasi.</li>
        @endforelse
    </ul>
    <div class="mt-6">{{ $notifications->links() }}</div>
</div>
@endsection
