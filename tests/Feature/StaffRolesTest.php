<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StaffRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_kitchen_cannot_manage_or_collect_cash(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kitchen']));
        $this->get('/kitchen')->assertOk();
        $this->get('/manager')->assertForbidden();
        $this->post('/manager/menu', [])->assertForbidden();
        $this->patchJson('/api/orders/1', ['paid' => true])->assertForbidden();
        $this->patchJson('/api/orders/1', ['paid' => true, 'status' => 'ready'])->assertForbidden();
    }

    public function test_cashier_can_collect_cash_but_cannot_prepare_or_edit_menu(): void
    {
        $id = DB::table('orders')->insertGetId(['table_number' => '07', 'items' => '[]', 'total' => 100, 'status' => 'new', 'paid' => false, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs(User::factory()->create(['role' => 'cashier']));
        $this->get('/manager')->assertOk()->assertDontSee('Team &amp; access', false);
        $this->get('/kitchen')->assertForbidden();
        $this->patchJson('/api/menu/1', ['available' => false])->assertForbidden();
        $this->patchJson('/api/orders/'.$id, ['status' => 'ready'])->assertForbidden();
        $this->patchJson('/api/orders/'.$id, ['paid' => true])->assertUnprocessable();
        $this->assertDatabaseHas('orders', ['id' => $id, 'paid' => false, 'status' => 'new']);
    }

    public function test_only_owner_can_create_staff_and_cannot_create_owner_through_form(): void
    {
        $data = ['name' => 'Cook', 'email' => 'cook@example.test', 'role' => 'kitchen', 'password' => 'long-secure-password', 'password_confirmation' => 'long-secure-password'];
        $this->actingAs(User::factory()->create(['role' => 'manager']))->post('/manager/staff', $data)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'owner']))->post('/manager/staff', $data)->assertRedirect('/manager/staff');
        $this->assertDatabaseHas('users', ['email' => 'cook@example.test', 'role' => 'kitchen']);
        $this->post('/manager/staff', [...$data, 'email' => 'other@example.test', 'role' => 'owner'])->assertSessionHasErrors('role');
    }
}
