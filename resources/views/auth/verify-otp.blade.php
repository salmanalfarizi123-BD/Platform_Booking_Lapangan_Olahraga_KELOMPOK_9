@extends('layouts.app')
@section('title', 'Verifikasi Email – PlayField')

@section('content')
<div class="mx-auto w-full max-w-sm px-4 py-12">
    @include('auth._shell-start', ['heading' => 'Verifikasi email Anda', 'sub' => 'Kami mengirim kode 6 digit ke '.$email.'. Kode berlaku '.\App\Services\OtpService::TTL_MINUTES.' menit.'])

    <div class="card mt-8 p-6">
        <form method="POST" action="{{ route('verification.confirm') }}" class="space-y-4">
            @csrf
            @include('auth._otp-input')
            <button class="btn btn-signal w-full py-3">Verifikasi</button>
        </form>

        <form method="POST" action="{{ route('verification.send') }}" class="mt-5 text-center text-sm text-ink/60">
            @csrf
            Belum menerima kode? <button class="link">Kirim ulang</button>
        </form>
    </div>

    <div class="mt-4 flex items-center justify-center gap-4 text-sm">
        <a href="{{ route('home') }}" class="link">Lanjut menjelajah</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-ink/60 hover:text-ink">Keluar</button></form>
    </div>
</div>
@endsection
