<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TableQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_print_active_table_qr_cards(): void
    {
        $this->get('/manager/tables/print')->assertRedirect('/login');
        config(['app.guest_url' => 'https://restaurant.example']);
        $this->actingAs(User::factory()->create())->get('/manager/tables/print')->assertOk()->assertSee('https://restaurant.example/menu/07')->assertSee('<svg', false);
        DB::table('dining_tables')->where('number', '07')->update(['active' => false]);
        $this->get('/manager/tables/print')->assertOk()->assertSee('No active tables to print.');
    }
}
