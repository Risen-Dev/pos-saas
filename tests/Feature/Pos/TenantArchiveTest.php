<?php

namespace Tests\Feature\Pos;

use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TenantArchiveTest extends PosTestCase
{
    private function sale(User $owner): Order
    {
        $product = $this->product($owner);
        $this->shift($owner);
        $this->actingAs($owner)->postJson('/pos', $this->checkout($product))->assertOk();

        return Order::withoutGlobalScopes()->where('tenant_id', $owner->tenant_id)->firstOrFail();
    }

    public function test_archiving_keeps_transactions_and_payout_history(): void
    {
        $owner = $this->shop();
        $order = $this->sale($owner);
        DB::table('withdrawal_requests')->insert(['tenant_id' => $owner->tenant_id, 'reference_number' => 'WDR-OLD', 'bank_name' => 'BCA', 'account_number' => '1', 'account_name' => 'A', 'amount' => 10000, 'status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);
        $tenantId = $owner->tenant_id;

        $this->actingAs($owner)->delete('/tenants/'.$tenantId)->assertRedirect(route('tenants.index'))->assertSessionHas('success');

        $this->assertSoftDeleted('tenants', ['id' => $tenantId]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'tenant_id' => $tenantId]);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id]);
        $this->assertDatabaseHas('withdrawal_requests', ['reference_number' => 'WDR-OLD']);
        $this->assertDatabaseHas('activity_logs', ['tenant_id' => $tenantId, 'action' => 'tenant.archived']);
        $this->assertNull($owner->fresh()->tenant_id);
        $this->assertSame($tenantId, $order->fresh()->tenant->id, 'Historical records still resolve their business.');
    }

    public function test_business_with_balance_or_pending_payout_cannot_be_archived(): void
    {
        $owner = $this->shop();
        DB::table('tenant_wallets')->insert(['tenant_id' => $owner->tenant_id, 'balance' => 15000]);
        $this->actingAs($owner)->delete('/tenants/'.$owner->tenant_id)->assertSessionHas('error');
        $this->assertNotSoftDeleted('tenants', ['id' => $owner->tenant_id]);

        DB::table('tenant_wallets')->where('tenant_id', $owner->tenant_id)->update(['balance' => 0]);
        DB::table('withdrawal_requests')->insert(['tenant_id' => $owner->tenant_id, 'reference_number' => 'WDR-PENDING', 'bank_name' => 'BCA', 'account_number' => '1', 'account_name' => 'A', 'amount' => 10000, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        $this->delete('/tenants/'.$owner->tenant_id)->assertSessionHas('error');
        $this->assertNotSoftDeleted('tenants', ['id' => $owner->tenant_id]);
    }

    public function test_only_the_owner_can_archive(): void
    {
        $owner = $this->shop();
        $staff = User::factory()->create(['role' => 'admin', 'tenant_id' => $owner->tenant_id]);
        $this->actingAs($staff)->delete('/tenants/'.$owner->tenant_id)->assertForbidden();
        $this->assertNotSoftDeleted('tenants', ['id' => $owner->tenant_id]);
    }

    public function test_staff_of_an_archived_business_are_signed_out_instead_of_looping(): void
    {
        $owner = $this->shop();
        $cashier = User::factory()->create(['role' => 'kasir', 'tenant_id' => $owner->tenant_id]);
        Tenant::findOrFail($owner->tenant_id)->delete();

        $this->actingAs($cashier)->get('/pos')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
