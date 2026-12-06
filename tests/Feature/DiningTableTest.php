<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DiningTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_and_pause_tables(): void
    {
        $this->get('/manager/tables')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->post('/manager/tables', ['number' => 'Patio-1', 'seats' => 6])->assertRedirect('/manager/tables');
        $this->get('/menu/Patio-1')->assertOk();
        $id = DB::table('dining_tables')->where('number', 'Patio-1')->value('id');
        $this->patch('/manager/tables/'.$id, ['active' => 0])->assertRedirect('/manager/tables');
        $this->get('/menu/Patio-1')->assertNotFound();
        $this->postJson('/api/orders', ['table' => 'Patio-1', 'items' => [['id' => 1, 'quantity' => 1]]])->assertUnprocessable();
    }
}
