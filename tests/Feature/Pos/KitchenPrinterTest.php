<?php

namespace Tests\Feature\Pos;

use App\Models\Order;
use App\Models\User;
use App\Services\KitchenPrinter;
use Illuminate\Support\Facades\DB;

class KitchenPrinterTest extends PosTestCase
{
    private function foodShop(): User
    {
        $user = $this->shop();
        $user->tenant->update(['business_type' => 'food', 'business_modules' => ['goods', 'food']]);

        return $user->fresh();
    }

    private function configure(User $user): string
    {
        $this->actingAs($user)->put('/business/kitchen-printer', ['active' => 1, 'host' => '192.168.1.50', 'port' => 9100, 'paper' => 80])->assertSessionHasNoErrors();
        $this->post('/business/kitchen-printer/token')->assertSessionHas('bridge_token');

        return session('bridge_token');
    }

    public function test_paid_kitchen_order_is_queued_claimed_by_the_bridge_and_reported_printed(): void
    {
        $user = $this->foodShop();
        $token = $this->configure($user);
        $product = $this->product($user, ['product_name' => 'Nasi Goreng', 'requires_preparation' => true]);
        $this->shift($user);
        $this->postJson('/pos', $this->checkout($product, ['order_type' => 'dine_in', 'table_number' => '7', 'items' => [['id' => $product->id, 'quantity' => 2, 'note' => 'tidak pedas']], 'grand_total' => 20000, 'paid_amount' => 20000]))
            ->assertOk()->assertJsonPath('kitchen_printing', true);
        $order = Order::firstOrFail();
        $this->assertDatabaseHas('kitchen_print_jobs', ['order_id' => $order->id, 'status' => 'pending']);

        $this->getJson('/api/kitchen-bridge/jobs')->assertUnauthorized();
        $jobs = $this->withToken($token)->getJson('/api/kitchen-bridge/jobs')->assertOk()
            ->assertJsonPath('jobs.0.host', '192.168.1.50')->assertJsonPath('jobs.0.port', 9100)->json('jobs');
        $bytes = base64_decode($jobs[0]['data']);
        $this->assertStringStartsWith("\x1B@", $bytes);
        $this->assertStringContainsString('MEJA 7', $bytes);
        $this->assertStringContainsString('2x NASI GORENG', $bytes);
        $this->assertStringContainsString('tidak pedas', $bytes);
        $this->assertStringEndsWith("\x1DV\x42\x00", $bytes);
        // Sudah diambil: tidak dibagikan dua kali.
        $this->withToken($token)->getJson('/api/kitchen-bridge/jobs')->assertJsonCount(0, 'jobs');

        $this->withToken($token)->postJson('/api/kitchen-bridge/jobs/'.$jobs[0]['id'], ['status' => 'printed'])->assertOk();
        $this->assertDatabaseHas('kitchen_print_jobs', ['order_id' => $order->id, 'status' => 'printed']);
        $this->actingAs($user)->get('/kitchen')->assertOk()->assertSee('Tercetak di printer dapur');
        $this->get('/business')->assertOk()->assertSee('Jembatan cetak terhubung');
    }

    public function test_failed_printing_retries_then_falls_back_to_manual_ticket_without_touching_the_order(): void
    {
        $user = $this->foodShop();
        $token = $this->configure($user);
        $product = $this->product($user, ['requires_preparation' => true]);
        $this->shift($user);
        $this->postJson('/pos', $this->checkout($product, ['order_type' => 'takeaway']))->assertOk();
        $order = Order::firstOrFail();

        for ($attempt = 1; $attempt <= KitchenPrinter::MAX_ATTEMPTS; $attempt++) {
            $job = $this->withToken($token)->getJson('/api/kitchen-bridge/jobs')->assertJsonCount(1, 'jobs')->json('jobs.0');
            $this->withToken($token)->postJson('/api/kitchen-bridge/jobs/'.$job['id'], ['status' => 'failed', 'error' => 'Printer offline'])->assertOk();
        }
        $this->withToken($token)->getJson('/api/kitchen-bridge/jobs')->assertJsonCount(0, 'jobs');
        $this->assertDatabaseHas('kitchen_print_jobs', ['order_id' => $order->id, 'status' => 'failed', 'error' => 'Printer offline']);
        $this->assertSame(['paid', 'completed', 'queued'], [$order->fresh()->payment_status, $order->fresh()->order_status, $order->fresh()->kitchen_status]);
        $this->actingAs($user)->get('/kitchen')->assertOk()->assertSee('Gagal cetak: Printer offline')->assertSee('Kirim ulang');

        $this->post('/kitchen/'.$order->id.'/print')->assertRedirect();
        $this->assertSame(2, DB::table('kitchen_print_jobs')->where('order_id', $order->id)->count());
    }

    public function test_no_queue_without_printer_and_tokens_are_per_outlet(): void
    {
        $user = $this->foodShop();
        $product = $this->product($user, ['requires_preparation' => true]);
        $this->shift($user);
        $this->actingAs($user)->postJson('/pos', $this->checkout($product))->assertOk()->assertJsonPath('kitchen_printing', false);
        $this->assertDatabaseCount('kitchen_print_jobs', 0);

        $this->put('/business/kitchen-printer', ['active' => 1, 'host' => 'http://bad host', 'paper' => 58])->assertSessionHasErrors('host');
        $other = $this->foodShop();
        $otherToken = $this->configure($other);
        $firstToken = $this->configure($user);
        $this->assertNotSame($otherToken, $firstToken);
        $this->postJson('/pos', $this->checkout($product))->assertOk();
        $this->withToken($otherToken)->getJson('/api/kitchen-bridge/jobs')->assertJsonCount(0, 'jobs');
        $this->withToken($firstToken)->getJson('/api/kitchen-bridge/jobs')->assertJsonCount(1, 'jobs');

        $retail = $this->shop();
        $this->actingAs($retail)->put('/business/kitchen-printer', ['active' => 1, 'host' => '10.0.0.2', 'paper' => 58])->assertForbidden();
    }
}
