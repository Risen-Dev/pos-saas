<?php

namespace Tests\Feature\Pos;

use App\Models\DiningTable;
use App\Models\Order;
use App\Models\User;

class FoodToolsTest extends PosTestCase
{
    private function foodShop(): User
    {
        $user = $this->shop();
        $user->tenant->update(['business_type' => 'food', 'business_modules' => ['goods', 'food']]);

        return $user->fresh();
    }

    public function test_tables_can_be_added_in_bulk_and_are_occupied_by_dine_in_orders(): void
    {
        $user = $this->foodShop();
        $this->actingAs($user)->post('/tables', ['count' => 3])->assertSessionHasNoErrors();
        $this->post('/tables', ['name' => 'VIP', 'seats' => 6])->assertSessionHasNoErrors();
        $this->post('/tables', ['name' => 'VIP'])->assertSessionHasErrors('name');
        $this->assertSame(['01', '02', '03', 'VIP'], DiningTable::orderBy('sort')->pluck('name')->all());

        $product = $this->product($user);
        $this->shift($user);
        $this->postJson('/pos', $this->checkout($product, ['order_type' => 'dine_in', 'table_number' => '02']))->assertOk()
            ->assertJsonPath('kitchen_ticket_url', '/kitchen/'.Order::firstOrFail()->id.'/ticket');
        $table = DiningTable::where('name', '02')->firstOrFail();
        $this->assertNotNull($table->occupied_since);
        $this->assertSame(Order::firstOrFail()->id, $table->current_order_id);
        $this->get('/tables')->assertOk()->assertSee('Terisi')->assertSee('Tambah pesanan');
        $this->get('/pos?table=02')->assertOk()->assertSee('"tablePrefill":"02"', false)->assertSee('data-testid="pos-table"', false);

        $this->delete('/tables/'.$table->id)->assertStatus(422);
        $this->patch('/tables/'.$table->id.'/clear')->assertRedirect();
        $this->assertNull($table->fresh()->occupied_since);
        $this->delete('/tables/'.$table->id)->assertRedirect();
        $this->assertSame(3, DiningTable::count());
    }

    public function test_kitchen_ticket_prints_kitchen_lines_with_the_table(): void
    {
        $user = $this->foodShop();
        $product = $this->product($user, ['product_name' => 'Nasi Goreng', 'requires_preparation' => true]);
        $this->shift($user);
        $this->actingAs($user)->postJson('/pos', $this->checkout($product, ['order_type' => 'dine_in', 'table_number' => '7', 'items' => [['id' => $product->id, 'quantity' => 1, 'note' => 'tidak pedas']]]))->assertOk();

        $this->get('/kitchen/'.Order::firstOrFail()->id.'/ticket')->assertOk()
            ->assertSee('MEJA 7')->assertSee('Nasi Goreng')->assertSee('tidak pedas')->assertSee('window.print', false);
        $this->get('/kitchen')->assertOk()->assertSee('Cetak tiket dapur', false);
    }

    public function test_tables_and_tickets_need_the_food_module_and_managers_manage_tables(): void
    {
        $retail = $this->shop();
        $this->actingAs($retail)->get('/tables')->assertForbidden();

        $user = $this->foodShop();
        $cashier = User::factory()->create(['tenant_id' => $user->tenant_id, 'role' => 'kasir', 'status' => 'active']);
        $this->actingAs($cashier)->get('/tables')->assertOk()->assertDontSee('data-testid="table-bulk"', false);
        $this->post('/tables', ['count' => 2])->assertRedirect();
        $this->assertSame(0, DiningTable::count());
    }

    public function test_split_bill_pays_lines_as_separate_orders_with_their_own_method(): void
    {
        $user = $this->foodShop();
        $tea = $this->product($user, ['product_name' => 'Teh', 'sell_price' => 5000]);
        $rice = $this->product($user, ['product_name' => 'Nasi', 'sell_price' => 20000]);
        $this->shift($user);
        $this->actingAs($user);
        // Two payers share one table: the client sends each part as its own checkout.
        $this->postJson('/pos', $this->checkout($tea, ['order_type' => 'dine_in', 'table_number' => '01', 'grand_total' => 5000, 'paid_amount' => 5000]))->assertOk();
        $this->postJson('/pos', $this->checkout($rice, ['order_type' => 'dine_in', 'table_number' => '01', 'grand_total' => 20000, 'paid_amount' => 20000, 'payment_method' => 'transfer', 'manual_confirmed' => true]))->assertOk();
        $this->assertSame(['cash', 'transfer'], Order::orderBy('id')->pluck('payment_method')->all());
    }
}
