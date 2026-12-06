<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_screens_and_order_data_require_login(): void
    {
        $this->get('/kitchen')->assertRedirect('/login');
        $this->get('/manager')->assertRedirect('/login');
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->get('/kitchen')->assertOk();
        $this->get('/manager')->assertOk()->assertSee('Service overview')->assertSee('Record cash payment');
    }
}
