<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\User;
use App\Services\OtpService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(): User
    {
        return User::create(['name' => 'Budi', 'email' => 'budi@example.test', 'phone' => '081234567890', 'password' => 'password123', 'role' => 'customer']);
    }

    /** Kode dari email terakhir yang dikirim. */
    private function lastCode(): string
    {
        $code = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    private function wrongCode(string $real): string
    {
        return $real === '111111' ? '222222' : '111111';
    }

    public function test_registration_sends_otp_and_the_code_verifies_the_email(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Budi', 'email' => 'budi@example.test', 'phone' => '081234567890', 'role' => 'customer',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'budi@example.test')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());

        $this->actingAs($user)->post(route('verification.confirm'), ['code' => $this->lastCode()])->assertRedirect();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_wrong_codes_are_rejected_and_attempts_are_limited(): void
    {
        $user = $this->user();
        app(OtpService::class)->send($user->email, 'verify');
        $code = $this->lastCode();

        for ($i = 0; $i < OtpService::MAX_ATTEMPTS; $i++) {
            $this->actingAs($user)->post(route('verification.confirm'), ['code' => $this->wrongCode($code)])->assertSessionHasErrors('code');
        }

        // Setelah 5 percobaan salah, kode yang benar pun ditolak.
        $this->actingAs($user)->post(route('verification.confirm'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = $this->user();
        app(OtpService::class)->send($user->email, 'verify');
        $code = $this->lastCode();

        Carbon::setTestNow(now()->addMinutes(OtpService::TTL_MINUTES + 1));

        $this->actingAs($user)->post(route('verification.confirm'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_resending_too_quickly_is_throttled(): void
    {
        $user = $this->user();
        app(OtpService::class)->send($user->email, 'verify');

        $this->actingAs($user)->post(route('verification.send'))->assertSessionHasErrors('code');
        Mail::assertSent(OtpMail::class, 1);
    }

    public function test_user_can_login_with_an_email_otp_and_it_is_single_use(): void
    {
        $user = $this->user();

        $this->post(route('login.otp.send'), ['email' => 'BUDI@example.test'])->assertRedirect(route('login.otp.verify'));
        $code = $this->lastCode();

        $this->withSession(['otp_email' => 'budi@example.test'])
            ->post(route('login.otp.confirm'), ['code' => $code])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        auth()->logout();
        $this->withSession(['otp_email' => 'budi@example.test'])
            ->post(route('login.otp.confirm'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_otp_login_does_not_reveal_whether_an_email_exists(): void
    {
        $this->post(route('login.otp.send'), ['email' => 'tidak-ada@example.test'])->assertRedirect(route('login.otp.verify'));

        Mail::assertNothingSent();
    }

    public function test_deactivated_users_receive_no_otp(): void
    {
        $user = $this->user();
        $user->forceFill(['is_active' => false])->save();

        $this->post(route('login.otp.send'), ['email' => $user->email])->assertRedirect(route('login.otp.verify'));

        Mail::assertNothingSent();
    }
}
