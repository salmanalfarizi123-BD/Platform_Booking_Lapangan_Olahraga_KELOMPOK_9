@extends('layouts.app')
@section('title', 'Atur Kata Sandi Baru – PlayField')

@section('content')
<div class="mx-auto w-full max-w-sm px-4 py-12">
    @include('auth._shell-start', ['heading' => 'Atur kata sandi baru', 'sub' => 'Kode dikirim ke '.$email.' dan berlaku '.\App\Services\OtpService::TTL_MINUTES.' menit.'])

    <div class="card mt-8 p-6">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            @include('auth._otp-input')

            <div>
                <label for="password" class="label">Kata sandi baru</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                <p class="mt-1 text-xs text-ink/60">Minimal 8 karakter, kombinasi huruf dan angka.</p>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Ulangi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </div>
            <button class="btn btn-signal w-full py-3">Simpan kata sandi</button>
        </form>

        <form method="POST" action="{{ route('password.email') }}" class="mt-5 text-center text-sm text-ink/60">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            Belum menerima kode? <button class="link">Kirim ulang</button>
        </form>
    </div>

    <p class="card mt-4 p-4 text-center text-sm"><a href="{{ route('password.request') }}" class="link">Ganti email</a> · <a href="{{ route('login') }}" class="link">Kembali ke halaman masuk</a></p>
</div>
@endsection
