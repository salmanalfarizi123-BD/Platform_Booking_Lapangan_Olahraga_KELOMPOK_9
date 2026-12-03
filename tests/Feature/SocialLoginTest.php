<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'social.google.client_id' => 'id', 'social.google.client_secret' => 'secret',
        ]);
    }

    private function fakeProviderUser(string $id, ?string $email, bool $verified): void
    {
        $user = (new SocialiteUser)->map(['id' => $id, 'name' => 'Budi Pemain', 'email' => $email, 'avatar' => 'https://example.test/a.png']);
        $user->user = ['email_verified' => $verified];

        Socialite::shouldReceive('buildProvider->user')->andReturn($user);
    }

    public function test_google_login_creates_a_verified_customer(): void
    {
        $this->fakeProviderUser('g-1', 'budi@example.test', true);

        $this->get(route('social.callback', 'google'))->assertRedirect();

        $user = User::where('email', 'budi@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame('customer', $user->role->value);
        $this->assertNull($user->password);
        $this->assertSame(1, SocialAccount::where('provider', 'google')->where('provider_id', 'g-1')->count());
    }

    public function test_google_links_to_existing_account_with_the_same_verified_email(): void
    {
        $existing = User::create(['name' => 'Budi', 'email' => 'budi@example.test', 'password' => 'password123', 'role' => 'customer']);
        $this->fakeProviderUser('g-2', 'budi@example.test', true);

        $this->get(route('social.callback', 'google'))->assertRedirect();

        $this->assertAuthenticatedAs($existing);
        $this->assertSame(1, User::count());
        $this->assertTrue($existing->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_provider_email_never_takes_over_an_existing_account(): void
    {
        User::create(['name' => 'Budi', 'email' => 'budi@example.test', 'password' => 'password123', 'role' => 'customer']);
        $this->fakeProviderUser('g-9', 'budi@example.test', false);

        $this->get(route('social.callback', 'google'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(0, SocialAccount::count());
    }

    public function test_deactivated_users_cannot_login_via_social(): void
    {
        $user = User::create(['name' => 'Budi', 'email' => 'budi@example.test', 'password' => 'password123', 'role' => 'customer']);
        $user->forceFill(['is_active' => false])->save();
        $this->fakeProviderUser('g-3', 'budi@example.test', true);

        $this->get(route('social.callback', 'google'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_unconfigured_provider_returns_404(): void
    {
        config(['social.google.client_id' => null]);

        $this->get(route('social.redirect', 'google'))->assertNotFound();
    }
}
