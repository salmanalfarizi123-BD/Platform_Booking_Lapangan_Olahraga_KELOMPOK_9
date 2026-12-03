<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use App\Exceptions\OtpException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah, atau akun Anda dinonaktifkan.']);
        }

        $request->session()->regenerate();
        ActivityLog::record('auth.login', Auth::user(), 'Login');

        return redirect()->intended(Auth::user()->dashboardRoute());
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'role' => ['required', Rule::in([Role::Customer->value, Role::Owner->value])],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'phone.regex' => 'Nomor telepon tidak valid.',
        ]);

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        try {
            $user->sendEmailVerificationNotification(); // kode OTP
        } catch (OtpException $e) {
            session()->flash('error', $e->getMessage().' Anda bisa meminta kode lagi di halaman berikut.');
        }

        return redirect()->route('verification.notice');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
