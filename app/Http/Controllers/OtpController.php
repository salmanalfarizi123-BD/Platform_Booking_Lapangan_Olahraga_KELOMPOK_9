<?php

namespace App\Http\Controllers;

use App\Exceptions\OtpException;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OtpController extends Controller
{
    public function __construct(protected OtpService $otp)
    {
    }

    // ------------------------------------------------ Verifikasi email (akun yang sudah login)

    public function verifyForm(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect($request->user()->dashboardRoute());
        }

        return view('auth.verify-otp', ['email' => $request->user()->email]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']], ['code.*' => 'Masukkan 6 digit kode dari email.']);
        $user = $request->user();

        if (! $this->otp->verify($user->email, 'verify', $data['code'])) {
            return back()->withErrors(['code' => 'Kode salah atau sudah kedaluwarsa.']);
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        return redirect()->intended($user->dashboardRoute())->with('success', 'Email berhasil diverifikasi. Selamat datang di PlayField!');
    }

    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect($request->user()->dashboardRoute());
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (OtpException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return back()->with('success', 'Kode baru sudah dikirim ke email Anda.');
    }

    // ------------------------------------------------ Masuk tanpa kata sandi (kode OTP)

    public function loginForm()
    {
        return view('auth.login-otp');
    }

    public function loginSend(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);
        $email = strtolower(trim($data['email']));

        // Respons sama untuk email terdaftar maupun tidak (mencegah penelusuran akun).
        $user = User::whereRaw('lower(email) = ?', [$email])->where('is_active', true)->first();

        if ($user) {
            try {
                $this->otp->send($email, 'login');
            } catch (OtpException $e) {
                return back()->withInput()->withErrors(['email' => $e->getMessage()]);
            }
        }

        session(['otp_email' => $email]);

        return redirect()->route('login.otp.verify')->with('success', 'Jika email terdaftar, kode 6 digit sudah dikirim.');
    }

    public function loginCodeForm(Request $request)
    {
        if (! session('otp_email')) {
            return redirect()->route('login.otp');
        }

        return view('auth.login-otp-code', ['email' => session('otp_email')]);
    }

    public function loginVerify(Request $request)
    {
        $email = session('otp_email');
        if (! $email) {
            return redirect()->route('login.otp');
        }

        $data = $request->validate(['code' => ['required', 'digits:6']], ['code.*' => 'Masukkan 6 digit kode dari email.']);
        $user = User::whereRaw('lower(email) = ?', [$email])->where('is_active', true)->first();

        if (! $user || ! $this->otp->verify($email, 'login', $data['code'])) {
            return back()->withErrors(['code' => 'Kode salah atau sudah kedaluwarsa.']);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified(); // menerima kode di email = bukti kepemilikan email
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        session()->forget('otp_email');
        ActivityLog::record('auth.login', $user, 'Login via kode OTP');

        return redirect()->intended($user->dashboardRoute());
    }
}
