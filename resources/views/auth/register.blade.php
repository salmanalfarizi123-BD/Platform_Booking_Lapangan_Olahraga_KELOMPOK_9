@extends('layouts.app')
@section('title', 'Daftar – PlayField')

@section('content')
<div class="mx-auto w-full max-w-sm px-4 py-12">
    @include('auth._shell-start', ['heading' => 'Buat akun PlayField', 'sub' => 'Gratis. Verifikasi cukup dengan kode OTP dari email.'])

    <div class="card mt-8 p-6">
        @include('auth.social-buttons')

        <div class="my-5 flex items-center gap-3 text-xs text-ink/50"><span class="h-px flex-1 bg-line"></span>atau daftar dengan email<span class="h-px flex-1 bg-line"></span></div>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            <fieldset>
                <legend class="label">Saya ingin</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (['customer' => ['Bermain', 'Booking lapangan'], 'owner' => ['Menyewakan', 'Kelola venue']] as $value => [$title, $desc])
                        <label class="cursor-pointer rounded-xl border border-line p-3 has-[:checked]:border-court has-[:checked]:bg-turf-50">
                            <input type="radio" name="role" value="{{ $value }}" class="sr-only" @checked(old('role', 'customer') === $value)>
                            <span class="block text-sm font-bold">{{ $title }}</span>
                            <span class="block text-xs text-ink/60">{{ $desc }}</span>
                        </label>
                    @endforeach
                </div>
                @error('role')<p class="field-error">{{ $message }}</p>@enderror
            </fieldset>
            <div>
                <label for="name" class="label">Nama lengkap</label>
                <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name" class="input">
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="input">
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone" class="label">No. WhatsApp</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" placeholder="08xxxxxxxxxx" class="input">
                @error('phone')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="label">Kata sandi</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                <p class="hint">Minimal 8 karakter, kombinasi huruf dan angka.</p>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </div>
            <button class="btn btn-signal w-full py-3">Daftar dan kirim kode OTP</button>
        </form>
    </div>

    <p class="card mt-4 p-4 text-center text-sm">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a></p>
</div>
@endsection
