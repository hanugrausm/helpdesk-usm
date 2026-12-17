<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeleteUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_archive_releases_credentials_and_new_account_cannot_inherit_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['email'=>'student@example.test', 'username'=>'student']);
        $ticket = $user->tickets()->create(['category_id'=>Category::create(['name'=>'Jaringan'])->id,
            'title'=>'Gangguan jaringan', 'description'=>'Internet tidak dapat diakses.', 'status'=>'open']);
        DB::table('sessions')->insert(['id'=>'old-session', 'user_id'=>$user->id, 'payload'=>'', 'last_activity'=>time()]);
        DB::table('password_reset_tokens')->insert(['email'=>$user->email, 'token'=>'old-token']);
        $this->actingAs($admin)->get('/admin/pengguna')->assertOk()->assertSee('Arsipkan pengguna');
        $this->delete(route('admin.users.delete', $user))->assertRedirect(route('admin.users'))->assertSessionHas('success');
        $archived = $user->fresh();
        $this->assertNotNull($archived->archived_at);
        $this->assertFalse($archived->active);
        $this->assertSame($user->email, $archived->archived_email);
        $this->assertSame($user->username, $archived->archived_username);
        $this->assertNotEquals($user->email, $archived->email);
        $this->assertDatabaseMissing('sessions', ['user_id'=>$user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email'=>$user->email]);
        $this->assertDatabaseHas('tickets', ['id'=>$ticket->id, 'user_id'=>$user->id, 'status'=>'open']);
        $this->get('/admin/pengguna?q=student')->assertDontSee($user->email);
        $this->put(route('admin.users.update', $user), [])->assertForbidden();
        $this->delete(route('admin.users.delete', $user))->assertForbidden();
        $this->post('/logout');
        $this->post('/login', ['login'=>'student', 'password'=>'password'])->assertSessionHasErrors('login');
        $this->actingAs($admin)->post('/admin/pengguna', ['name'=>$user->name,'email'=>$user->email,'username'=>$user->username,'password'=>'password','role'=>'mahasiswa'])->assertRedirect();
        $new = User::where('username','student')->sole();
        $this->assertNotEquals($user->id, $new->id);
        $this->post('/logout');
        $this->post('/login', ['login'=>'student','password'=>'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($new);
        $this->get(route('tickets.show',$ticket))->assertForbidden();
    }

    public function test_only_admin_can_archive_and_cannot_archive_self(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $user = User::factory()->create();
        $this->delete(route('admin.users.delete', $user))->assertRedirect('/login');
        foreach (['mahasiswa','petugas'] as $role) {
            $this->actingAs(User::factory()->create(['role'=>$role]))->delete(route('admin.users.delete',$user))->assertForbidden();
        }
        $this->actingAs($admin)->delete(route('admin.users.delete',$admin))->assertForbidden();
        $this->assertNull($admin->fresh()->archived_at);
    }

    public function test_archived_staff_assignment_released_and_admin_can_confirm_for_archived_reporter(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $student = User::factory()->create();
        $agent = User::factory()->create(['role'=>'petugas']);
        $data = ['category_id'=>Category::create(['name'=>'Jaringan'])->id,'title'=>'Gangguan jaringan','description'=>'Internet tidak dapat diakses.'];
        $ticket = $student->tickets()->make($data + ['status'=>'in_progress']);
        $ticket->assignee_id = $agent->id;
        $ticket->save();
        $ticket->events()->create(['user_id'=>$agent->id,'label'=>'Penanganan dimulai']);
        $resolved = $student->tickets()->make($data + ['status'=>'resolved']);
        $resolved->assignee_id = $agent->id;
        $resolved->save();
        $this->actingAs($admin)->delete(route('admin.users.delete',$student))->assertSessionHas('success');
        $this->assertSame('in_progress',$ticket->fresh()->status);
        $this->delete(route('admin.users.delete',$agent))->assertSessionHas('success');
        $this->assertSame('open',$ticket->fresh()->status);
        $this->assertNull($ticket->fresh()->assignee_id);
        $this->assertDatabaseHas('ticket_events',['ticket_id'=>$ticket->id,'user_id'=>$agent->id]);
        $this->assertSame($agent->id,$resolved->fresh()->assignee_id);
        $this->get(route('tickets.show',$resolved))->assertOk()->assertSee('Konfirmasi penyelesaian');
        $this->post(route('tickets.confirm',$resolved),['action'=>'close','rating'=>5])->assertRedirect();
        $this->assertSame('closed',$resolved->fresh()->status);
        $this->assertNull($resolved->fresh()->rating);
    }
}
