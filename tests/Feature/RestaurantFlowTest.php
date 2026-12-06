<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class RestaurantFlowTest extends TestCase {
 use RefreshDatabase;
 public function test_guest_order_reaches_kitchen_with_server_prices(): void {
  $id=DB::table('menu_items')->insertGetId(['name'=>'Test dish','category'=>'Mains','price'=>500,'available'=>true]);
  $this->get('/menu/07')->assertOk();
  $response=$this->postJson('/api/orders',['table'=>'07','items'=>[['id'=>$id,'quantity'=>2]]])->assertCreated()->assertJsonPath('message','Order sent to kitchen');
  $this->getJson('/api/order-status/'.$response->json('token'))->assertOk()->assertJsonPath('status','new');
  $this->actingAs(User::factory()->create())->getJson('/api/orders')->assertOk()->assertJsonPath('0.total',1000)->assertJsonPath('0.status','new');
 }
}


