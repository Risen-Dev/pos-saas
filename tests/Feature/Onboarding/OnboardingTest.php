<?php

namespace Tests\Feature\Onboarding;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\VerifyEmailNotification as VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function plans(): Plan
    {
        Plan::create(['name' => 'Growth', 'slug' => 'growth', 'price' => 99000, 'max_outlets' => 1, 'is_active' => true, 'is_public' => true]);

        return Plan::create(['name' => 'Starter', 'slug' => 'starter', 'price' => 0, 'duration_days' => null, 'max_outlets' => 1, 'is_active' => true, 'is_public' => true]);
    }

    private function business(): array
    {
        return ['name' => 'Kopi Senja', 'business_type' => 'food', 'email' => 'toko@example.com', 'phone' => '0800', 'address' => 'Jakarta'];
    }

    public function test_first_business_gets_free_plan_automatically(): void
    {
        $starter = $this->plans();
        $user = User::factory()->create(['role' => 'admin', 'tenant_id' => null]);

        $this->actingAs($user)->post('/setup-business', $this->business())->assertRedirect(route('getting-started'));

        $tenant = Tenant::firstOrFail();
        $this->assertSame($starter->id, $tenant->currentPlan()?->id);
        $this->actingAs($user->fresh())->get('/dashboard')->assertOk();
    }

    public function test_free_plan_is_not_given_to_additional_businesses(): void
    {
        $this->plans();
        $user = User::factory()->create(['role' => 'admin', 'tenant_id' => null]);
        $this->actingAs($user)->post('/setup-business', $this->business());
        $this->assertDatabaseCount('subscriptions', 1);

        // Starter hanya 1 outlet: bisnis kedua ditolak dan tidak mendapat paket gratis kedua.
        $this->actingAs($user->fresh())->post('/tenants', ['name' => 'Cabang 2'] + $this->business());
        $this->assertDatabaseCount('tenants', 1);
        $this->assertDatabaseCount('subscriptions', 1);
    }

    private function mockGoogle(string $id, string $email, bool $verified = true): void
    {
        $googleUser = (new SocialiteUser)->setRaw(['email_verified' => $verified])->map([
            'id' => $id, 'name' => 'Budi', 'email' => $email,
        ]);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_new_google_user_skips_email_verification(): void
    {
        Notification::fake();
        $this->mockGoogle('g-1', 'budi@example.com');

        $this->get('/auth/google/callback')->assertRedirect(route('tenants.create'));

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertAuthenticatedAs($user);
        Notification::assertNothingSent();
    }

    public function test_unverified_google_email_still_requires_verification(): void
    {
        Notification::fake();
        $this->mockGoogle('g-2', 'ani@example.com', false);

        $this->get('/auth/google/callback')->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'ani@example.com')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_google_login_takes_over_unverified_preregistered_account(): void
    {
        $attacker = User::factory()->unverified()->create(['email' => 'korban@example.com', 'password' => Hash::make('rahasia-penyerang')]);
        $this->mockGoogle('g-3', 'korban@example.com');

        $this->get('/auth/google/callback')->assertRedirect(route('tenants.create'));

        $user = $attacker->fresh();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame('g-3', $user->google_id);
        $this->assertFalse(Hash::check('rahasia-penyerang', $user->password));
    }
}
