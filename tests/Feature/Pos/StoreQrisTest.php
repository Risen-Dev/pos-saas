<?php

namespace Tests\Feature\Pos;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Support\StoreQris;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoreQrisTest extends PosTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(StoreQris::DISK);
    }

    private function starter(User $user): User
    {
        $plan = Plan::firstOrCreate(['slug' => 'starter'], ['name' => 'Starter', 'price' => 0]);
        Subscription::withoutGlobalScopes()->where('tenant_id', $user->tenant_id)->update(['plan_id' => $plan->id]);

        return $user->fresh();
    }

    private function cashierOf(User $owner): User
    {
        return User::factory()->create(['role' => 'cashier', 'tenant_id' => $owner->tenant_id]);
    }

    private function storedPath(User $user): ?string
    {
        return Setting::withoutGlobalScopes()->where('tenant_id', $user->tenant_id)->where('key', StoreQris::SETTING_KEY)->value('value');
    }

    public function test_starter_admin_uploads_replaces_and_removes_store_qris_with_activity_log(): void
    {
        $admin = $this->starter($this->shop());
        $this->actingAs($admin)->get('/settings')->assertOk()->assertSee('Belum ada gambar QRIS.');

        $this->post('/settings/qris', ['qris_image' => UploadedFile::fake()->image('qris.png', 400, 400)])->assertRedirect()->assertSessionHasNoErrors();
        $first = $this->storedPath($admin);
        $this->assertStringStartsWith('tenant-qris/'.$admin->tenant_id.'/', $first);
        Storage::disk(StoreQris::DISK)->assertExists($first);
        $this->get('/settings')->assertOk()->assertSee('data-testid="store-qris-preview"', false);
        $this->get('/store-qris')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->post('/settings/qris', ['qris_image' => UploadedFile::fake()->image('baru.jpg', 500, 500)])->assertRedirect();
        $second = $this->storedPath($admin);
        $this->assertNotSame($first, $second);
        Storage::disk(StoreQris::DISK)->assertMissing($first);
        Storage::disk(StoreQris::DISK)->assertExists($second);

        $this->delete('/settings/qris')->assertRedirect();
        $this->assertNull($this->storedPath($admin));
        Storage::disk(StoreQris::DISK)->assertMissing($second);
        $this->get('/store-qris')->assertNotFound();

        $actions = ActivityLog::withoutGlobalScopes()->where('tenant_id', $admin->tenant_id)->orderBy('id')->pluck('action')->all();
        $this->assertSame(['settings.qris_uploaded', 'settings.qris_replaced', 'settings.qris_removed'], array_values(array_filter($actions, fn ($a) => str_starts_with($a, 'settings.qris'))));
    }

    public function test_upload_rejects_unsafe_or_oversized_files(): void
    {
        $admin = $this->shop();
        $this->actingAs($admin);
        $svg = UploadedFile::fake()->createWithContent('qris.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        foreach ([
            $svg,
            UploadedFile::fake()->create('qris.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->image('besar.png', 400, 400)->size(StoreQris::MAX_KB + 1),
            UploadedFile::fake()->image('kecil.png', 40, 40),
        ] as $file) {
            $this->post('/settings/qris', ['qris_image' => $file])->assertSessionHasErrors('qris_image');
        }
        $this->assertNull($this->storedPath($admin));
        $this->assertSame([], Storage::disk(StoreQris::DISK)->allFiles());
    }

    public function test_cashier_sees_own_store_qris_but_cannot_change_it_and_other_tenants_never_see_it(): void
    {
        $admin = $this->shop();
        $this->actingAs($admin)->post('/settings/qris', ['qris_image' => UploadedFile::fake()->image('qris.png', 300, 300)]);
        $path = $this->storedPath($admin);

        $cashier = $this->cashierOf($admin);
        $this->actingAs($cashier)->get('/store-qris')->assertOk();
        $this->post('/settings/qris', ['qris_image' => UploadedFile::fake()->image('lain.png', 300, 300)])->assertRedirect();
        $this->delete('/settings/qris')->assertRedirect();
        $this->assertSame($path, $this->storedPath($admin));

        $other = $this->shop();
        $this->actingAs($other)->get('/store-qris')->assertNotFound();
        // Nilai setting yang menunjuk ke folder tenant lain tidak pernah disajikan.
        Setting::withoutGlobalScopes()->create(['tenant_id' => $other->tenant_id, 'key' => StoreQris::SETTING_KEY, 'value' => $path]);
        $this->get('/store-qris')->assertNotFound();
        $this->get('/pos')->assertOk()->assertDontSee('alt="QRIS toko untuk dipindai pelanggan"', false);
    }

    public function test_pos_shows_store_qris_and_manual_qris_sale_is_recorded_without_cash_or_wallet_then_refunds_from_drawer(): void
    {
        $admin = $this->starter($this->shop());
        $product = $this->product($admin, ['manage_stock' => true]);
        $this->shift($admin);
        $this->actingAs($admin)->get('/pos')->assertOk()->assertSee('Belum ada gambar QRIS toko')->assertDontSee('value="midtrans"', false);

        $this->post('/settings/qris', ['qris_image' => UploadedFile::fake()->image('qris.png', 300, 300)]);
        $this->get('/pos')->assertOk()->assertSee('alt="QRIS toko untuk dipindai pelanggan"', false)->assertSee('Sudah dibayar');

        $this->postJson('/pos', $this->checkout($product, ['payment_method' => 'qris_manual', 'manual_confirmed' => true]))->assertOk();
        $order = Order::firstOrFail();
        $this->assertSame('qris_manual', $order->payment_method);
        $this->assertSame('paid', $order->payment_status);
        $this->assertDatabaseCount('cash_entries', 0);
        $this->assertDatabaseCount('tenant_wallets', 0);
        $this->getJson('/shifts/summary')->assertJsonPath('cash_expected', 100000);
        $this->get('/orders/'.$order->id.'/print')->assertOk()->assertSee('QRIS toko (manual)');
        $this->get('/reports')->assertOk()->assertSee('Masuk langsung ke rekening toko');
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('refund diberikan tunai dari laci kas toko');

        $this->post('/orders/'.$order->id.'/returns', [
            'operation_key' => (string) Str::uuid(), 'item_id' => $order->items->first()->id,
            'quantity' => 1, 'restock' => 1, 'reason' => 'Salah pilih',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(10, $product->fresh()->stock);
        $this->getJson('/shifts/summary')->assertJsonPath('cash_expected', 90000);
        $this->assertDatabaseCount('tenant_wallets', 0);
        $this->assertStringContainsString('QRIS toko (manual)', ActivityLog::withoutGlobalScopes()->where('action', 'order.return')->value('description'));
    }
}
