<?php

namespace App\Http\Controllers;

use App\Exceptions\OtpException;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * Lupa kata sandi: kode OTP dikirim ke email, lalu pengguna mengatur kata sandi baru.
 * Alur: forgot-password (isi email) -> reset-password (isi kode + kata sandi baru) -> login.
 */
class PasswordResetController extends Controller
{
    public function __construct(protected OtpService $otp)
    {
    }

    public function requestForm()
    {
        return view('auth.forgot-password');
    }

    public function send(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);
        $email = strtolower(trim($data['email']));

        // Respons sama untuk email terdaftar maupun tidak (mencegah penelusuran akun).
        $user = User::whereRaw('lower(email) = ?', [$email])->where('is_active', true)->first();
        if ($user) {
            try {
                $this->otp->send($email, 'password_reset');
            } catch (OtpException $e) {
                return back()->withInput()->withErrors(['email' => $e->getMessage()]);
            }
        }

        session(['reset_email' => $email]);

        return redirect()->route('password.reset')->with('success', 'Jika email terdaftar, kode 6 digit sudah dikirim.');
    }

    public function resetForm()
    {
        if (! session('reset_email')) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-password', ['email' => session('reset_email')]);
    }

    public function update(Request $request)
    {
        $email = session('reset_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['code.*' => 'Masukkan 6 digit kode dari email.']);

        $user = User::whereRaw('lower(email) = ?', [$email])->where('is_active', true)->first();
        if (! $user || ! $this->otp->verify($email, 'password_reset', $data['code'])) {
            return back()->withErrors(['code' => 'Kode salah atau sudah kedaluwarsa.']);
        }

        $user->forceFill(['password' => $data['password']])->save(); // di-hash otomatis oleh cast 'hashed'
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified(); // menerima kode di email = bukti kepemilikan email
        }

        session()->forget('reset_email');
        ActivityLog::record('auth.password_reset', $user, 'Kata sandi diubah via OTP');

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }
}
