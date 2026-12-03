@extends('layouts.app')
@section('title', 'Masukkan Kode OTP – PlayField')

@section('content')
<div class="mx-auto w-full max-w-sm px-4 py-12">
    @include('auth._shell-start', ['heading' => 'Masukkan kode', 'sub' => 'Kode dikirim ke '.$email.' dan berlaku '.\App\Services\OtpService::TTL_MINUTES.' menit.'])

    <div class="card mt-8 p-6">
        <form method="POST" action="{{ route('login.otp.confirm') }}" class="space-y-4">
            @csrf
            @include('auth._otp-input')
            <button class="btn btn-signal w-full py-3">Masuk</button>
        </form>

        <form method="POST" action="{{ route('login.otp.send') }}" class="mt-5 text-center text-sm text-ink/60">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            Belum menerima kode? <button class="link">Kirim ulang</button>
        </form>
    </div>

    <p class="card mt-4 p-4 text-center text-sm"><a href="{{ route('login.otp') }}" class="link">Ganti email</a> · <a href="{{ route('login') }}" class="link">Masuk dengan kata sandi</a></p>
</div>
@endsection
