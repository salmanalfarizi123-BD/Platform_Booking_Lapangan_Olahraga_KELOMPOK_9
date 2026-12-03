@extends('layouts.app')
@section('title', 'Profil – PlayField')

@section('content')
<div class="mx-auto max-w-xl px-4 py-10">
    <h1 class="text-3xl font-extrabold">Profil</h1>
    <form method="POST" action="{{ route('profile.update') }}" class="card mt-6 space-y-5 p-6">
        @csrf @method('PUT')
        <div>
            <label for="name" class="label">Nama</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="input">
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone" class="label">No. WhatsApp</label>
                <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required class="input">
                @error('phone')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <fieldset class="space-y-4 border-t border-line pt-5">
            <legend class="label">Ganti kata sandi (opsional)</legend>
            @if (filled($user->password))
                <div>
                    <input name="current_password" type="password" placeholder="Kata sandi saat ini" autocomplete="current-password" class="input">
                    @error('current_password')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            @else
                <p class="text-sm text-ink/60">Akun Anda masuk lewat Google. Anda bisa membuat kata sandi agar bisa masuk dengan email juga.</p>
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <input name="password" type="password" placeholder="Kata sandi baru" autocomplete="new-password" class="input">
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <input name="password_confirmation" type="password" placeholder="Ulangi kata sandi baru" autocomplete="new-password" class="input">
            </div>
        </fieldset>
        <button class="btn btn-primary">Simpan perubahan</button>
    </form>
</div>
@endsection
