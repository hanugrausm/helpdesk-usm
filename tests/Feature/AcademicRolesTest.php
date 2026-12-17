<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcademicRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_hans_is_promoted_without_changing_credentials_and_lecturer_is_provisioned_once(): void
    {
        $hans = User::factory()->create(['role'=>'admin','username'=>'hans']);
        $admin = User::factory()->create(['role'=>'admin']);
        $password = $hans->password;
        $migration = require database_path('migrations/2026_12_17_000004_add_owner_and_lecturer.php');
        $migration->up();
        $migration->up();
        $this->assertSame('owner', $hans->fresh()->role);
        $this->assertSame($password, $hans->fresh()->password);
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseHas('users', ['role'=>'dosen','name'=>'Krida Pandu Gunata, S.Pd., M.Kom.','username'=>'dosen','active'=>false]);
    }

    public function test_migration_does_not_promote_unrelated_admin_when_hans_is_missing(): void
    {
        $admin = User::factory()->create(['role'=>'admin','username'=>'not-hans']);
        $migration = require database_path('migrations/2026_12_17_000004_add_owner_and_lecturer.php');
        try {
            $migration->up();
            $this->fail('Expected missing owner to abort migration.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Owner belum ditemukan', $e->getMessage());
        }
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertDatabaseMissing('users', ['role'=>'dosen']);
    }

    public function test_admin_cannot_open_system_or_escalate_privileges(): void
    {
        $owner = User::factory()->create(['role'=>'owner']);
        $admin = User::factory()->create(['role'=>'admin']);
        $peer = User::factory()->create(['role'=>'admin']);
        $dosen = User::factory()->create(['role'=>'dosen']);
        $student = User::factory()->create();
        $this->actingAs($admin)->get('/admin/pengguna')->assertOk()->assertDontSee($owner->email)->assertDontSee($dosen->email);
        foreach (['/admin/sistem','/admin/log','/akademik'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
        $this->putJson('/admin/sistem', [])->assertForbidden();
        $this->postJson('/admin/sistem/backup', [])->assertForbidden();
        $this->postJson('/admin/sistem/restore', [])->assertForbidden();
        foreach ([$owner, $peer, $dosen] as $target) {
            $this->putJson(route('admin.users.update',$target), [])->assertForbidden();
            $this->deleteJson(route('admin.users.delete',$target))->assertForbidden();
            $this->patchJson(route('admin.users.restore',$target))->assertForbidden();
        }
        foreach (['owner','admin','dosen'] as $role) {
            $this->postJson('/admin/pengguna',['name'=>'Test','email'=>'new@example.test','password'=>'testing123','role'=>$role])->assertUnprocessable()->assertJsonValidationErrors('role');
            $this->putJson(route('admin.users.update',$student),['name'=>'Test','active'=>1,'role'=>$role])->assertUnprocessable()->assertJsonValidationErrors('role');
        }
        $this->actingAs($owner)->get('/admin/sistem')->assertOk();
        $this->get('/admin/pengguna')->assertOk()->assertSee($dosen->email);
        $this->deleteJson(route('admin.users.delete',$owner))->assertForbidden();
        $this->put(route('admin.users.update',$dosen),['name'=>$dosen->name,'active'=>1,'role'=>'dosen','password'=>'testing123'])->assertSessionHas('success');
        $this->assertTrue(Hash::check('testing123',$dosen->fresh()->password));
    }

    public function test_lecturer_login_and_online_documents_and_session_demo_are_isolated(): void
    {
        User::provisionLecturer();
        $dosen = User::where('role','dosen')->firstOrFail();
        $dosen->active = true;
        $dosen->password = 'testing123';
        $dosen->save();
        $this->post('/login',['login'=>'dosen','password'=>'testing123'])->assertRedirect('/akademik');
        $this->get('/dashboard')->assertRedirect('/akademik');
        $this->get('/akademik')->assertOk()->assertSee('Krida Pandu Gunata, S.Pd., M.Kom.');
        foreach (['arsitektur','api','pengujian','panduan','demo/mvc','demo/mvp','demo/mvvm'] as $page) {
            $this->get('/akademik/'.$page)->assertOk();
        }
        $this->get('/akademik/pengujian')->assertSee('M16')->assertSee('LULUS');
        foreach (['/tickets','/api/tickets','/mvp','/mvvm','/admin/pengguna','/admin/sistem','/admin/log'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
        $this->postJson('/api/tickets', [])->assertForbidden();
        $this->getJson('/akademik/demo/api?status=open&priority=high')->assertOk()->assertJsonPath('meta.total',1);
        $payload = ['title'=>'Tiket demo baru','description'=>'Ini contoh latihan dosen.', 'category_id'=>1,'priority'=>'high'];
        $this->postJson('/akademik/demo/api', array_replace($payload,['title'=>'abc']))->assertUnprocessable();
        $this->postJson('/akademik/demo/api', $payload)->assertCreated()->assertJsonPath('data.title','Tiket demo baru');
        $this->getJson('/akademik/demo/api')->assertJsonPath('meta.total',4);
        $this->get('/akademik/demo/mvc')->assertSee('Tiket demo baru');
        $this->assertDatabaseCount('tickets',0);
        $this->delete('/akademik/demo')->assertRedirect('/akademik');
        $this->getJson('/akademik/demo/api')->assertJsonPath('meta.total',3);
        $this->post('/logout');
        $this->getJson('/akademik/demo/api')->assertUnauthorized();
    }

    public function test_student_and_agent_are_denied_academic_portal(): void
    {
        foreach (['mahasiswa','petugas'] as $role) {
            $this->actingAs(User::factory()->create(['role'=>$role]))->getJson('/akademik')->assertForbidden();
            $this->postJson('/akademik/demo/api',[])->assertForbidden();
        }
    }
}
