<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Exceptions\OtpException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

class SocialAuthController extends Controller
{
    private const PROVIDERS = [
        'google' => GoogleProvider::class,
    ];

    public function redirect(Request $request, string $provider)
    {
        if (isset(self::PROVIDERS[$provider]) && ! config("social.{$provider}.client_id") && app()->environment('local')) {
            return $this->fail('Login '.ucfirst($provider).' belum dikonfigurasi. Isi '.strtoupper($provider).'_CLIENT_ID dan '.strtoupper($provider).'_CLIENT_SECRET di .env (lihat README).');
        }

        $driver = $this->driver($provider);

        // Pendaftaran sebagai mitra lewat tombol sosial di halaman daftar.
        session(['social_role' => $request->query('role') === 'owner' ? 'owner' : 'customer']);

        return $driver->redirect();
    }

    public function callback(Request $request, string $provider)
    {
        $driver = $this->driver($provider);
        $label = ucfirst($provider);

        if ($request->has('error')) {
            return $this->fail("Masuk dengan {$label} dibatalkan.");
        }

        try {
            $social = $driver->user();
        } catch (\Throwable $e) {
            report($e);

            return $this->fail("Gagal masuk dengan {$label}. Silakan coba lagi.");
        }

        $verified = $this->emailVerified($provider, $social);
        $account = \App\Models\SocialAccount::with('user')
            ->where('provider', $provider)->where('provider_id', (string) $social->getId())->first();

        if ($account) {
            $user = $account->user;
        } else {
            $email = $social->getEmail();
            if (! $email) {
                return $this->fail("{$label} tidak membagikan alamat email. Daftar dengan email Anda secara manual.");
            }

            $user = User::where('email', $email)->first();

            if ($user && ! $verified) {
                // Mencegah pengambilalihan akun: jangan menautkan lewat email yang tidak terjamin keasliannya.
                return $this->fail('Email ini sudah terdaftar. Masuk dengan email dan kata sandi Anda.');
            }

            if (! $user) {
                $role = session('social_role') === 'owner' ? 'owner' : 'customer';
                $user = new User([
                    'name' => $social->getName() ?: Str::before($email, '@'),
                    'email' => $email,
                    'role' => $role,
                ]);
                $user->avatar = $social->getAvatar();
                if ($verified) {
                    $user->email_verified_at = now();
                }
                $user->save();

                if (! $verified) {
                    try {
                        $user->sendEmailVerificationNotification();
                    } catch (OtpException) {
                        // pengguna bisa meminta kode lagi di halaman verifikasi
                    }
                }
            }

            $user->socialAccounts()->create(['provider' => $provider, 'provider_id' => (string) $social->getId()]);
        }

        if (! $user->is_active) {
            return $this->fail('Akun Anda dinonaktifkan. Hubungi admin.');
        }

        if ($verified && ! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }
        if (! $user->avatar && $social->getAvatar()) {
            $user->forceFill(['avatar' => $social->getAvatar()])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        session()->forget('social_role');
        ActivityLog::record('auth.login', $user, "Login via {$label}");

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->intended($user->dashboardRoute());
    }

    private function driver(string $provider)
    {
        abort_unless(isset(self::PROVIDERS[$provider]) && config("social.{$provider}.client_id"), 404);

        return Socialite::buildProvider(self::PROVIDERS[$provider], array_merge(
            config("social.{$provider}"),
            ['redirect' => route('social.callback', $provider)]
        ));
    }

    private function emailVerified(string $provider, SocialUser $social): bool
    {
        if ($provider === 'google') {
            return (bool) ($social->user['email_verified'] ?? $social->user['verified_email'] ?? false);
        }

        return false; // penyedia lain dianggap tidak menjamin email; pengguna baru tetap menerima kode OTP.
    }

    private function fail(string $message)
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
