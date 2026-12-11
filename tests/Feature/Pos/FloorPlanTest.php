<?php

namespace Tests\Feature\Pos;

use App\Models\DiningTable;
use App\Models\User;

class FloorPlanTest extends PosTestCase
{
    private function foodShop(string $role = 'admin'): User
    {
        $user = $this->shop($role);
        $user->tenant->update(['business_type' => 'food', 'business_modules' => ['goods', 'food']]);

        return $user->fresh();
    }

    public function test_manager_saves_table_positions_and_cashier_sees_them_with_status(): void
    {
        $user = $this->foodShop();
        $this->actingAs($user)->post('/tables', ['count' => 2, 'area' => 'Teras'])->assertSessionHasNoErrors();
        [$first, $second] = DiningTable::orderBy('name')->get()->all();

        $this->patchJson('/tables/layout', ['tables' => [
            ['id' => $first->id, 'x' => 120, 'y' => 300, 'shape' => 'round'],
            ['id' => $second->id, 'x' => 640, 'y' => 520, 'shape' => 'wide'],
        ]])->assertOk()->assertJsonPath('success', true);
        $this->assertSame([120, 300, 'round'], [$first->fresh()->pos_x, $first->fresh()->pos_y, $first->fresh()->shape]);

        $product = $this->product($user);
        $this->shift($user);
        $this->postJson('/pos', $this->checkout($product, ['order_type' => 'dine_in', 'table_number' => $second->name]))->assertOk();

        $this->getJson('/tables/plan')->assertOk()
            ->assertJsonPath('tables.0.x', 120)->assertJsonPath('tables.0.area', 'Teras')->assertJsonPath('tables.0.busy', false)
            ->assertJsonPath('tables.1.shape', 'wide')->assertJsonPath('tables.1.busy', true)->assertJsonPath('tables.1.total', 10000);
        $this->get('/tables')->assertOk()->assertSee('data-testid="table-plan"', false)->assertSee('Atur denah');
        $this->get('/pos')->assertOk()->assertSee('data-testid="pos-table-plan"', false)->assertSee('Pilih meja di denah');
    }

    public function test_layout_is_validated_scoped_to_the_tenant_and_managed_by_managers_only(): void
    {
        $user = $this->foodShop();
        $this->actingAs($user)->post('/tables', ['count' => 1]);
        $table = DiningTable::firstOrFail();

        $this->patchJson('/tables/layout', ['tables' => [['id' => $table->id, 'x' => 1200, 'y' => 0, 'shape' => 'square']]])->assertUnprocessable();
        $this->patchJson('/tables/layout', ['tables' => [['id' => $table->id, 'x' => 10, 'y' => 0, 'shape' => 'star']]])->assertUnprocessable();

        $other = $this->foodShop();
        $this->actingAs($other)->patchJson('/tables/layout', ['tables' => [['id' => $table->id, 'x' => 10, 'y' => 10, 'shape' => 'square']]])->assertStatus(422);
        $this->assertNull($table->fresh()->pos_x);

        $cashier = User::factory()->create(['tenant_id' => $user->tenant_id, 'role' => 'kasir', 'status' => 'active']);
        $this->actingAs($cashier)->patchJson('/tables/layout', ['tables' => [['id' => $table->id, 'x' => 10, 'y' => 10, 'shape' => 'square']]]);
        $this->assertNull($table->fresh()->pos_x);
        $this->getJson('/tables/plan')->assertOk()->assertJsonPath('tables.0.x', null);
        $this->get('/tables')->assertOk()->assertDontSee('Atur denah');
    }
}
