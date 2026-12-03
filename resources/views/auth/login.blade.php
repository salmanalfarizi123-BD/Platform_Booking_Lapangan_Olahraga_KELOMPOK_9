@extends('layouts.app')
@section('title', 'Masuk – PlayField')

@section('content')
<div class="mx-auto w-full max-w-sm px-4 py-12">
    @include('auth._shell-start', ['heading' => 'Masuk ke PlayField'])

    <div class="card mt-8 p-6">
        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input">
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="label">Kata sandi</label>
                    <a href="{{ route('password.request') }}" class="mb-1.5 text-xs font-semibold text-court hover:underline">Lupa kata sandi?</a>
                </div>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="rounded border-line text-court"> Ingat saya</label>
            <button class="btn btn-signal w-full py-3">Masuk</button>
        </form>

        <div class="my-5 flex items-center gap-3 text-xs text-ink/50"><span class="h-px flex-1 bg-line"></span>atau<span class="h-px flex-1 bg-line"></span></div>

        @include('auth.social-buttons', ['otp' => true])
    </div>

    <p class="card mt-4 p-4 text-center text-sm">Baru di PlayField? <a href="{{ route('register') }}" class="link">Buat akun</a></p>

    @if (app()->environment('local'))
        <div class="mt-6 rounded-2xl border border-dashed border-line p-4 text-xs text-ink/70">
            <p class="font-bold text-ink">Akun demo dari seeder (kata sandi: <code>password123</code>)</p>
            <p class="mt-1">Admin: admin@playfield.test<br>Mitra: owner@playfield.test<br>Pemain: pemain@playfield.test</p>
        </div>
    @endif
</div>
@endsection
