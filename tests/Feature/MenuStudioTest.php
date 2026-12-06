<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MenuStudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_and_update_a_dish(): void
    {
        $this->get('/manager/menu')->assertRedirect('/login');

        $this->actingAs(User::factory()->create());
        $this->post('/manager/menu', [
            'name' => 'Garden bowl',
            'category' => 'Mains',
            'description' => 'Seasonal greens',
            'price' => 1200,
        ])->assertRedirect('/manager/menu');

        $id = DB::table('menu_items')->where('name', 'Garden bowl')->value('id');
        $this->assertNotNull($id);
        $this->get('/api/menu')->assertOk()->assertJsonFragment(['name' => 'Garden bowl']);

        $this->patch('/manager/menu/'.$id, [
            'name' => 'Garden bowl',
            'category' => 'Mains',
            'description' => 'Seasonal greens',
            'price' => 1300,
            'available' => 0,
        ])->assertRedirect('/manager/menu');

        $this->assertDatabaseHas('menu_items', ['id' => $id, 'price' => 1300, 'available' => 0]);
    }
}
