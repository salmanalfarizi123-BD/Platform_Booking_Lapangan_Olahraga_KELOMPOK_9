{{-- Kolom kode 6 digit + petunjuk mode development --}}
@if (session('dev_otp'))
    <div class="mb-4 rounded-xl border border-dashed border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
        <p class="font-bold">Mode pengembangan</p>
        <p class="mt-0.5">Email hanya ditulis ke log. Kode Anda: <span class="font-mono text-base font-extrabold tracking-widest">{{ session('dev_otp') }}</span></p>
    </div>
@endif
<label for="code" class="label">Kode 6 digit</label>
<input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="••••••"
       class="input text-center text-2xl font-extrabold tracking-[0.5em]" value="">
@error('code')<p class="field-error">{{ $message }}</p>@enderror
