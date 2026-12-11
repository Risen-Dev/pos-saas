<?php

namespace Tests\Feature\Pos;

use App\Models\User;
use App\Notifications\BankAccountChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class FinanceSecurityTest extends PosTestCase
{
    private function staffAdmin(User $owner): User
    {
        return User::factory()->create(['role' => 'admin', 'tenant_id' => $owner->tenant_id]);
    }

    private function bank(array $overrides = []): array
    {
        return array_merge(['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Pemilik', 'current_password' => 'password'], $overrides);
    }

    public function test_staff_admin_cannot_view_change_bank_or_withdraw(): void
    {
        $owner = $this->shop();
        DB::table('tenant_wallets')->insert(['tenant_id' => $owner->tenant_id, 'balance' => 50000, 'bank_name' => 'BCA', 'account_number' => '1111111', 'account_name' => 'Pemilik']);
        $staff = $this->staffAdmin($owner);

        $this->actingAs($staff)->get('/finance')->assertForbidden();
        $this->postJson('/finance/settings', $this->bank(['account_number' => '9999999', 'account_name' => 'Staf']))->assertForbidden();
        $this->postJson('/finance/withdraw', ['amount' => 50000, 'idempotency_key' => (string) Str::uuid()])->assertForbidden();

        $this->assertDatabaseHas('tenant_wallets', ['tenant_id' => $owner->tenant_id, 'account_number' => '1111111', 'balance' => 50000]);
        $this->assertDatabaseCount('withdrawal_requests', 0);
    }

    public function test_bank_change_requires_the_owners_password(): void
    {
        Notification::fake();
        $owner = $this->shop();

        $this->actingAs($owner)->postJson('/finance/settings', $this->bank(['current_password' => 'salah']))->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->postJson('/finance/settings', $this->bank(['current_password' => null]))->assertUnprocessable();

        $this->assertDatabaseMissing('tenant_wallets', ['tenant_id' => $owner->tenant_id, 'account_number' => '1234567890']);
        Notification::assertNothingSent();
    }

    public function test_first_account_is_usable_immediately_and_owner_is_notified(): void
    {
        Notification::fake();
        $owner = $this->shop();
        DB::table('tenant_wallets')->insert(['tenant_id' => $owner->tenant_id, 'balance' => 20000]);

        $this->actingAs($owner)->postJson('/finance/settings', $this->bank())->assertOk();
        $this->postJson('/finance/withdraw', ['amount' => 10000, 'idempotency_key' => (string) Str::uuid()])->assertOk();

        Notification::assertSentTo($owner, BankAccountChangedNotification::class, fn ($n) => $n->isFirstAccount && $n->maskedAccount === '••••••7890');
        $this->assertDatabaseHas('activity_logs', ['tenant_id' => $owner->tenant_id, 'action' => 'finance.bank_account.added']);
    }

    public function test_replacing_an_account_holds_withdrawals_for_a_day_and_notifies_owner(): void
    {
        Notification::fake();
        $owner = $this->shop();
        DB::table('tenant_wallets')->insert(['tenant_id' => $owner->tenant_id, 'balance' => 50000, 'bank_name' => 'BCA', 'account_number' => '1111111', 'account_name' => 'Pemilik']);

        $this->actingAs($owner)->postJson('/finance/settings', $this->bank(['account_number' => '2222222']))->assertOk();
        $this->postJson('/finance/withdraw', ['amount' => 10000, 'idempotency_key' => (string) Str::uuid()])->assertStatus(423);
        $this->assertDatabaseHas('tenant_wallets', ['tenant_id' => $owner->tenant_id, 'balance' => 50000]);

        Notification::assertSentTo($owner, BankAccountChangedNotification::class, fn ($n) => ! $n->isFirstAccount);
        $this->assertDatabaseHas('activity_logs', ['tenant_id' => $owner->tenant_id, 'action' => 'finance.bank_account.changed']);

        $this->travel(25)->hours();
        $this->postJson('/finance/withdraw', ['amount' => 10000, 'idempotency_key' => (string) Str::uuid()])->assertOk();
        $this->assertDatabaseHas('withdrawal_requests', ['tenant_id' => $owner->tenant_id, 'account_number' => '2222222', 'amount' => 10000]);
    }

    public function test_saving_the_same_account_again_does_not_start_a_hold(): void
    {
        Notification::fake();
        $owner = $this->shop();
        DB::table('tenant_wallets')->insert(['tenant_id' => $owner->tenant_id, 'balance' => 50000, 'bank_name' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Pemilik']);

        $this->actingAs($owner)->postJson('/finance/settings', $this->bank())->assertOk();
        $this->postJson('/finance/withdraw', ['amount' => 10000, 'idempotency_key' => (string) Str::uuid()])->assertOk();
        Notification::assertNothingSent();
    }
}
