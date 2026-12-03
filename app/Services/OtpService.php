<?php

namespace App\Services;

use App\Exceptions\OtpException;
use App\Mail\OtpMail;
use App\Models\EmailOtp;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public const TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    /** Kirim kode 6 digit ke email. Melempar OtpException bila diminta terlalu sering atau email gagal terkirim. */
    public function send(string $email, string $purpose): void
    {
        $email = $this->normalize($email);
        $existing = EmailOtp::where('email', $email)->where('purpose', $purpose)->first();

        if ($existing) {
            $wait = self::RESEND_SECONDS - (now()->timestamp - $existing->last_sent_at->timestamp);
            if ($wait > 0) {
                throw new OtpException("Kode baru bisa diminta lagi dalam {$wait} detik.");
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailOtp::updateOrCreate(
            ['email' => $email, 'purpose' => $purpose],
            ['code_hash' => $this->hash($code), 'attempts' => 0, 'expires_at' => now()->addMinutes(self::TTL_MINUTES), 'last_sent_at' => now()]
        );

        try {
            Mail::to($email)->send(new OtpMail($code, $purpose));
        } catch (\Throwable $e) {
            report($e);
            throw new OtpException('Gagal mengirim email. Periksa alamat email atau coba lagi nanti.');
        }

        // Kemudahan development: tampilkan kode di layar bila email hanya ditulis ke log.
        if (app()->environment('local') && config('mail.default') === 'log') {
            session()->flash('dev_otp', $code);
        }
    }

    /** Periksa kode. Kode sekali pakai, kedaluwarsa, dan dibatasi jumlah percobaannya. */
    public function verify(string $email, string $purpose, string $code): bool
    {
        $otp = EmailOtp::where('email', $this->normalize($email))->where('purpose', $purpose)->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        $otp->increment('attempts');

        if (! hash_equals($otp->code_hash, $this->hash(trim($code)))) {
            return false;
        }

        $otp->delete();

        return true;
    }

    protected function normalize(string $email): string
    {
        return strtolower(trim($email));
    }

    protected function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
