<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsernameTest extends TestCase
{
    use RefreshDatabase;

    public function test_username_from_email_is_unique_and_login_accepts_both_identifiers(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.test']);
        $second = User::factory()->create(['email' => 'admin@other.test']);
        $this->assertSame('admin', $user->username);
        $this->assertSame('admin-2', $second->username);
        $this->post('/login', ['login' => 'ADMIN', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'ADMIN', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->post('/login', ['login' => $second->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($second);
    }

    public function test_admin_and_user_can_manage_username_with_duplicate_protection(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin']);
        $this->actingAs($admin)->post('/admin/pengguna', [
            'name'=>'Alya', 'email'=>'alya@example.test', 'username'=>'ALYA', 'role'=>'mahasiswa', 'password'=>'testing123',
        ])->assertRedirect();
        $user = User::where('email', 'alya@example.test')->sole();
        $this->assertSame('alya', $user->username);
        $this->get('/admin/pengguna?q=alya')->assertOk()->assertSee('alya@example.test');
        $this->put(route('admin.users.update', $user), ['name'=>'Alya', 'username'=>'ADMIN', 'role'=>'mahasiswa', 'active'=>1])->assertSessionHasErrors('username');
        $this->actingAs($user)->put('/profil', ['name'=>'Alya', 'username'=>'alya123'])->assertRedirect();
        $this->assertSame('alya123', $user->fresh()->username);
        $this->post('/logout');
        $this->post('/login', ['login'=>'alya123', 'password'=>'testing123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_log_in_with_username(): void
    {
        $user = User::factory()->create(['active'=>false, 'username'=>'nonaktif']);
        $this->post('/login', ['login'=>$user->username, 'password'=>'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}
