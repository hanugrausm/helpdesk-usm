<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RestoreUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_restore_original_account_and_login_with_new_password(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $user = User::factory()->create(['email'=>'hcl.usm@example.test','username'=>'hcl.usm']);
        $ticket = $user->tickets()->create(['category_id'=>Category::create(['name'=>'Jaringan'])->id,
            'title'=>'Tiket milik pengguna','description'=>'Deskripsi kendala jaringan.','status'=>'open']);
        $this->actingAs($admin)->delete(route('admin.users.delete',$user))->assertSessionHas('success');
        $this->get('/admin/pengguna')->assertDontSee('Username: hcl.usm');
        $this->get('/admin/pengguna?tab=arsip&q=hcl.usm')->assertOk()->assertSee('Username: hcl.usm')->assertSee('Pulihkan pengguna');
        $credentials = ['email'=>$user->email,'username'=>'HCL.USM','password'=>'SandiBaru123!','password_confirmation'=>'SandiBaru123!'];
        $this->patch(route('admin.users.restore',$user),$credentials)->assertRedirect(route('admin.users'))->assertSessionHas('success');

        $restored = $user->fresh();
        $this->assertNull($restored->archived_at);
        $this->assertNull($restored->archived_email);
        $this->assertNull($restored->archived_username);
        $this->assertTrue($restored->active);
        $this->assertSame($user->email,$restored->email);
        $this->assertSame('hcl.usm',$restored->username);
        $this->assertTrue(Hash::check('SandiBaru123!',$restored->password));
        $this->assertDatabaseHas('tickets',['id'=>$ticket->id,'user_id'=>$user->id,'status'=>'open']);
        $this->get('/admin/pengguna?tab=arsip')->assertDontSee('Username: hcl.usm');
        $this->post('/logout');
        $this->post('/login',['login'=>'HCL.USM','password'=>'password'])->assertSessionHasErrors('login');
        $this->post('/login',['login'=>'HCL.USM','password'=>'SandiBaru123!'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($restored);
        $this->get(route('tickets.show',$ticket))->assertOk();
    }

    public function test_restore_cannot_take_over_reused_email_or_username(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $old = User::factory()->create(['email'=>'hans@example.test','username'=>'hans']);
        $this->actingAs($admin)->delete(route('admin.users.delete',$old))->assertSessionHas('success');
        $new = User::factory()->create(['email'=>'hans@example.test','username'=>'hans']);
        $data = ['email'=>'hans@example.test','username'=>'hans','password'=>'SandiBaru123!','password_confirmation'=>'SandiBaru123!'];
        $this->from('/admin/pengguna?tab=arsip')->patch(route('admin.users.restore',$old),$data)
            ->assertRedirect('/admin/pengguna?tab=arsip')->assertSessionHasErrors(['email','username']);
        $this->assertNotNull($old->fresh()->archived_at);
        $this->assertSame('hans',$new->fresh()->username);
        $this->patch(route('admin.users.restore',$old),array_replace($data,['email'=>'hans-lama@example.test','username'=>'hans-lama']))
            ->assertSessionHas('success');
        $this->assertSame('hans-lama',$old->fresh()->username);
        $this->assertSame('hans',$new->fresh()->username);
    }

    public function test_restore_only_for_admin_and_archived_user(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $target = User::factory()->create();
        $this->actingAs($admin)->patch(route('admin.users.restore',$target),[])->assertForbidden();
        $this->delete(route('admin.users.delete',$target))->assertSessionHas('success');
        foreach (['mahasiswa','petugas'] as $role) {
            $this->actingAs(User::factory()->create(['role'=>$role]))
                ->patch(route('admin.users.restore',$target),[])->assertForbidden();
        }
        $this->assertNotNull($target->fresh()->archived_at);
    }

    public function test_all_roles_can_login_using_username_or_email(): void
    {
        foreach (['admin','petugas','mahasiswa'] as $role) {
            $user = User::factory()->create(['role'=>$role,'username'=>'uji.'.$role]);
            foreach ([$user->username, $user->email] as $identifier) {
                $this->post('/login',['login'=>$identifier,'password'=>'password'])->assertRedirect('/dashboard');
                $this->assertAuthenticatedAs($user);
                $this->post('/logout');
                // Each login is a separate client for this functional test.
                $this->app['cache']->flush();
            }
        }
    }
}
