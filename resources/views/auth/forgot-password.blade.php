@extends('layouts.app')
@section('title', 'Lupa Kata Sandi – PlayField')

@section('content')
<div class="mx-auto w-full max-w-sm px-4 py-12">
    @include('auth._shell-start', ['heading' => 'Lupa kata sandi', 'sub' => 'Masukkan email akun Anda. Kami kirim kode 6 digit untuk mengatur kata sandi baru.'])

    <div class="card mt-8 p-6">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input">
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-signal w-full py-3">Kirim kode</button>
        </form>
    </div>

    <p class="card mt-4 p-4 text-center text-sm"><a href="{{ route('login') }}" class="link">Kembali ke halaman masuk</a></p>
</div>
@endsection
