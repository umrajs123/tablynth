<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BillingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_combines_orders_and_prints_receipt(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        foreach ([500, 700] as $amount) {
            DB::table('orders')->insert(['table_number' => '07', 'items' => json_encode([['name' => 'Dish', 'quantity' => 1, 'price' => $amount]]), 'total' => $amount, 'status' => 'served', 'paid' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->actingAs($cashier)->get('/manager/bills/07')->assertOk()->assertSee('Rs 1,200');
        $response = $this->post('/manager/bills/07/close', ['tax_percent' => 10, 'service_percent' => 5, 'cash_received' => 1500]);
        $bill = DB::table('bills')->first();
        $response->assertRedirect('/manager/receipts/'.$bill->id);
        $this->assertSame(1380, $bill->total);
        $this->assertSame(120, $bill->change_due);
        $this->assertSame(2, DB::table('orders')->where('bill_id', $bill->id)->where('paid', true)->count());
        $this->get('/manager/receipts/'.$bill->id)->assertOk()->assertSee('Rs 1,380');
        $this->post('/manager/bills/07/close', ['tax_percent' => 0, 'service_percent' => 0, 'cash_received' => 1500])->assertSessionHasErrors('table');
    }

    public function test_short_cash_and_kitchen_access_are_rejected(): void
    {
        DB::table('orders')->insert(['table_number' => '07', 'items' => '[]', 'total' => 500, 'status' => 'served', 'paid' => false, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs(User::factory()->create(['role' => 'cashier']))->post('/manager/bills/07/close', ['tax_percent' => 0, 'service_percent' => 0, 'cash_received' => 400])->assertSessionHasErrors('cash_received');
        $this->assertSame(0, DB::table('bills')->count());
        $this->actingAs(User::factory()->create(['role' => 'kitchen']))->get('/manager/bills')->assertForbidden();
    }
}
