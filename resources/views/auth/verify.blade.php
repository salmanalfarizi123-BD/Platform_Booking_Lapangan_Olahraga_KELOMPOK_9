@extends('layouts.app')
@section('title', 'Verifikasi Email – PlayField')

@section('content')
<div class="mx-auto max-w-md px-4 py-14 text-center">
    <h1 class="text-3xl font-extrabold">Cek email Anda</h1>
    <p class="mt-3 text-slate-600">Kami mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Verifikasi diperlukan sebelum Anda bisa melakukan booking.</p>
    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">@csrf
        <button class="btn btn-primary">Kirim ulang tautan</button>
    </form>
    <a href="{{ route('home') }}" class="link mt-6 inline-block text-sm">Lanjut menjelajah dulu</a>
</div>
@endsection
