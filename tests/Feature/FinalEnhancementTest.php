<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Ticket;
use App\Services\OwnerMfa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class FinalEnhancementTest extends TestCase
{
    use RefreshDatabase;
    private const URL='/akademik/demo/api';

    private function payload(array $overrides=[]): array
    {
        return array_replace(['actor'=>'alya','title'=>'Tiket latihan baru','description'=>'Koneksi latihan gagal diuji.','category_id'=>1,'priority'=>'high'],$overrides);
    }

    public function test_lab_eloquent_crud_workflow_policy_and_isolation(): void
    {
        $dosen=User::factory()->create(['role'=>'dosen']);
        $this->actingAs($dosen)->get('/akademik/lab')->assertOk()->assertSee('Interactive Testing Lab');
        $this->get('/akademik/rubrik')->assertOk()->assertSee('Rubrik penilaian');
        $this->get('/akademik/changelog')->assertOk();
        $this->postJson(self::URL,$this->payload(['title'=>'abc']))->assertUnprocessable();
        $this->postJson(self::URL,$this->payload(['status'=>null]))->assertUnprocessable();
        $this->postJson(self::URL,$this->payload(['actor'=>'owner']))->assertUnprocessable();
        $id=$this->postJson(self::URL,$this->payload())->assertCreated()->assertJsonPath('data.user_id',1)->json('data.id');
        $url=self::URL.'/'.$id;
        $this->getJson($url.'?actor=bima')->assertForbidden();
        $this->getJson(self::URL.'?actor=bima')->assertJsonPath('meta.total',0);
        $this->putJson($url,$this->payload(['actor'=>'bima']))->assertForbidden();
        $this->putJson($url,$this->payload(['title'=>'Judul latihan diperbaiki']))->assertOk()->assertJsonPath('data.title','Judul latihan diperbaiki');
        $this->patchJson($url,['actor'=>'alya','action'=>'assign'])->assertForbidden();
        $this->patchJson($url,['actor'=>'admin','action'=>'assign'])->assertOk()->assertJsonPath('data.status','assigned');
        $this->patchJson($url,['actor'=>'petugas','action'=>'resolve','solution'=>'Solusi sebelum proses dimulai'])->assertUnprocessable();
        $this->patchJson($url,['actor'=>'petugas','action'=>'start'])->assertOk()->assertJsonPath('data.status','in_progress');
        $this->patchJson($url,['actor'=>'petugas','action'=>'resolve','solution'=>'Koneksi telah diperbaiki.'])->assertOk()->assertJsonPath('data.status','resolved');
        $this->patchJson($url,['actor'=>'admin','action'=>'close'])->assertForbidden();
        $this->patchJson($url,['actor'=>'alya','action'=>'reopen'])->assertOk()->assertJsonPath('data.status','reopened');
        $this->patchJson($url,['actor'=>'petugas','action'=>'start'])->assertOk();
        $this->patchJson($url,['actor'=>'petugas','action'=>'resolve','solution'=>'Koneksi dipulihkan kembali.'])->assertOk();
        $this->patchJson($url,['actor'=>'alya','action'=>'close'])->assertOk()->assertJsonPath('data.status','closed');
        $this->deleteJson($url.'?actor=alya')->assertForbidden();
        $id=$this->postJson(self::URL,$this->payload())->assertCreated()->json('data.id');
        $this->deleteJson(self::URL.'/'.$id.'?actor=alya')->assertNoContent();
        $this->getJson(self::URL.'/'.$id)->assertNotFound();
        $this->assertDatabaseCount('tickets',0);
        $this->assertDatabaseCount('audit_events',0);
        $this->delete('/akademik/demo')->assertRedirect('/akademik');
        $this->getJson(self::URL)->assertJsonPath('meta.total',3);
    }

    public function test_monitor_and_audit_are_owner_only_and_credentials_are_not_logged(): void
    {
        $owner=User::factory()->create(['role'=>'owner']);
        $admin=User::factory()->create(['role'=>'admin']);
        $this->actingAs($admin)->getJson('/admin/health')->assertForbidden();
        $this->getJson('/admin/audit')->assertForbidden();
        $this->getJson('/admin/2fa')->assertForbidden();
        $this->actingAs($owner)->get('/admin/health')->assertOk()->assertSee('Terhubung');
        $this->post('/admin/pengguna',['name'=>'Mahasiswa Tes','email'=>'contoh@example.test','password'=>'StrongPassword-101','role'=>'mahasiswa'])->assertRedirect();
        $target=User::where('email','contoh@example.test')->firstOrFail();
        $this->put(route('admin.users.update',$target),['name'=>$target->name,'role'=>'petugas','active'=>1,'password'=>'StrongPassword-202'])->assertSessionHas('success');
        $latest=DB::table('audit_events')->where('action','user.updated')->latest('id')->first();
        $this->assertNotNull($latest);
        $changes=json_decode($latest->changes,true);
        $this->assertSame(['from'=>'mahasiswa','to'=>'petugas'],$changes['role']);
        $this->assertSame('changed',$changes['password']);
        $this->assertStringNotContainsString('StrongPassword',$latest->changes);
        $this->get('/admin/audit')->assertOk()->assertSee('user.updated')->assertDontSee('StrongPassword-202');
    }

    public function test_totp_vector_and_owner_activation_login_and_single_use_recovery(): void
    {
        $mfa=app(OwnerMfa::class);
        $this->assertSame('287082',$mfa->code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',1));
        $owner=User::factory()->create(['role'=>'owner','username'=>'hans']);
        $this->actingAs($owner)->get('/admin/2fa')->assertOk()->assertHeader('Cache-Control','no-store, private');
        $secret=Crypt::decryptString(session('owner.mfa.setup.key'));
        $step=intdiv(now()->timestamp,30);
        $code=$mfa->code($secret,$step);
        $this->post('/admin/2fa',['current_password'=>'wrong','code'=>$code])->assertSessionHasErrors('current_password');
        $this->post('/admin/2fa',['current_password'=>'password','code'=>$code])->assertOk()->assertSee('8 kode pemulihan');
        $record=DB::table('owner_mfa')->first();
        $this->assertNotSame($secret,$record->secret);
        $this->assertSame($step,(int)$record->last_step);
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login',['login'=>'hans','password'=>'password'])->assertRedirect('/login/verifikasi');
        $this->assertGuest();
        $this->getJson('/admin/health')->assertUnauthorized();
        $this->get('/login/verifikasi')->assertOk();
        $this->post('/login/verifikasi',['code'=>$code])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->travel(65)->seconds();
        $next=$mfa->code($secret,intdiv(now()->timestamp,30));
        $this->post('/login/verifikasi',['code'=>$next])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($owner);
        $this->travelBack();

        // Independent setup to verify recovery codes are hashed and single-use.
        DB::table('owner_mfa')->delete();
        $codes=$mfa->enable($owner->id,$secret,$step);
        $this->assertStringNotContainsString(str_replace('-','',$codes[0]),DB::table('owner_mfa')->first()->recovery_hashes);
        $this->assertTrue($mfa->consume($owner->id,$codes[0]));
        $this->assertFalse($mfa->consume($owner->id,$codes[0]));
        $this->delete('/admin/2fa',['current_password'=>'password','code'=>$codes[1]])->assertRedirect('/admin/2fa');
        $this->assertDatabaseCount('owner_mfa',0);
    }

    public function test_mfa_restore_resets_installation_bound_keys_and_preserves_audit(): void
    {
        $owner=User::factory()->create(['role'=>'owner','username'=>'hans']);
        $mfa=app(OwnerMfa::class);
        $codes=$mfa->enable($owner->id,$mfa->secret(),intdiv(now()->timestamp,30));
        $blob=$this->actingAs($owner)->post('/admin/sistem/backup',[
            'current_password'=>'password','password'=>'backup-long-key-123','password_confirmation'=>'backup-long-key-123','code'=>$codes[0],
        ])->assertOk()->getContent();
        $this->post('/admin/sistem/restore',[
            'current_password'=>'password','password'=>'backup-long-key-123','confirmation'=>'PULIHKAN','acknowledgement'=>1,'code'=>$codes[1],
            'backup_file'=>\Illuminate\Http\UploadedFile::fake()->createWithContent('backup.hdb',$blob),
        ])->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseCount('owner_mfa',0);
        $this->assertDatabaseHas('audit_events',['action'=>'backup.created']);
        $this->assertDatabaseHas('audit_events',['action'=>'backup.restored']);
    }

    public function test_owner_mfa_shell_reset_requires_confirmation(): void
    {
        $owner=User::factory()->create(['role'=>'owner','username'=>'hans']);
        $mfa=app(OwnerMfa::class);
        $mfa->enable($owner->id,$mfa->secret(),intdiv(now()->timestamp,30));
        $this->artisan('helpdesk:reset-owner-2fa',['username'=>'hans'])->expectsConfirmation('Reset 2FA Owner dan akhiri semua sesi akun ini?','no')->assertExitCode(1);
        $this->assertTrue($mfa->enabled($owner->id));
        $this->artisan('helpdesk:reset-owner-2fa',['username'=>'hans'])->expectsConfirmation('Reset 2FA Owner dan akhiri semua sesi akun ini?','yes')->assertExitCode(0);
        $this->assertFalse($mfa->enabled($owner->id));
        $this->assertDatabaseHas('audit_events',['actor'=>'server-cli','action'=>'mfa.server_reset']);
    }

    public function test_mfa_backup_requires_second_factor_when_enabled(): void
    {
        $owner=User::factory()->create(['role'=>'owner']);
        $mfa=app(OwnerMfa::class);
        $codes=$mfa->enable($owner->id,$mfa->secret(),intdiv(now()->timestamp,30));
        $payload=['current_password'=>'password','password'=>'backup-long-key-123','password_confirmation'=>'backup-long-key-123'];
        $this->actingAs($owner)->post('/admin/sistem/backup',$payload)->assertSessionHasErrors('code');
        $this->post('/admin/sistem/backup',$payload+['code'=>$codes[0]])->assertOk()->assertHeader('Content-Type','application/octet-stream');
        $this->post('/admin/sistem/backup',$payload+['code'=>$codes[0]])->assertSessionHasErrors('code');
    }
}
