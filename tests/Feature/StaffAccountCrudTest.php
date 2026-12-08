<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffAccountCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_edit_reset_password_and_delete_staff(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $member = User::factory()->create(['role' => 'kitchen']);
        DB::table('sessions')->insert(['id' => 'staff-session', 'user_id' => $member->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($owner)->get('/manager/staff/'.$member->id.'/edit')->assertOk()->assertSee('Edit team member');
        $this->patch('/manager/staff/'.$member->id, ['name' => 'Updated Cook', 'email' => 'updated@example.test', 'role' => 'cashier', 'password' => 'new-secure-password', 'password_confirmation' => 'new-secure-password'])->assertRedirect('/manager/staff');
        $member->refresh();
        $this->assertSame('cashier', $member->role);
        $this->assertTrue(Hash::check('new-secure-password', $member->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'staff-session']);
        $hash = $member->password;
        $this->patch('/manager/staff/'.$member->id, ['name' => 'Cashier', 'email' => $member->email, 'role' => 'cashier', 'password' => '', 'password_confirmation' => ''])->assertRedirect('/manager/staff');
        $this->assertSame($hash, $member->fresh()->password);
        $this->delete('/manager/staff/'.$member->id)->assertRedirect('/manager/staff');
        $this->assertDatabaseMissing('users', ['id' => $member->id]);
    }

    public function test_invalid_updates_and_owner_deletion_are_blocked(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $member = User::factory()->create(['role' => 'cashier']);
        $this->actingAs($owner)->patch('/manager/staff/'.$member->id, ['name' => 'Test', 'email' => $owner->email, 'role' => 'owner'])->assertSessionHasErrors(['email', 'role']);
        $this->patch('/manager/staff/'.$owner->id, ['name' => $owner->name, 'email' => $owner->email, 'role' => 'kitchen'])->assertSessionHasErrors('role');
        $this->delete('/manager/staff/'.$owner->id)->assertSessionHasErrors('account');
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'owner']);
        $this->actingAs($member)->get('/manager/staff/'.$owner->id.'/edit')->assertForbidden();
        $this->patch('/manager/staff/'.$owner->id, [])->assertForbidden();
        $this->delete('/manager/staff/'.$owner->id)->assertForbidden();
    }
}
