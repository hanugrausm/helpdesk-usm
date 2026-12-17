<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'cadangan-aman-2026!';

    private function backupData(): array
    {
        return ['current_password'=>'password','password'=>self::SECRET,'password_confirmation'=>self::SECRET];
    }

    private function restoreData(string $blob, string $password=self::SECRET): array
    {
        return ['current_password'=>'password','password'=>$password,'confirmation'=>'PULIHKAN','acknowledgement'=>1,
            'backup_file'=>UploadedFile::fake()->createWithContent('backup.hdb',$blob)];
    }

    public function test_encrypted_backup_roundtrip_with_attachments_and_archived_accounts(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role'=>'admin','username'=>'administrator']);
        $student = User::factory()->create(['name'=>'Pengguna Rahasia','username'=>'pelapor']);
        $archive = User::factory()->create(['name'=>'Akun lama']);
        $category = Category::create(['name'=>'Jaringan']);
        $path = 'bukti/original.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 backup attachment');
        $ticket = $student->tickets()->create(['title'=>'Tiket rahasia','description'=>'Deskripsi kendala jaringan.',
            'category_id'=>$category->id,'priority'=>'high','attachment'=>$path,'status'=>'open']);
        $ticket->events()->create(['user_id'=>$student->id,'label'=>'Tiket dibuat']);
        $this->actingAs($admin)->delete(route('admin.users.delete',$archive))->assertSessionHas('success');
        DB::table('system_settings')->insert(['id'=>1,'site_name'=>'Helpdesk Backup','session_lifetime'=>60,
            'expire_on_close'=>1,'sla_high'=>8,'sla_medium'=>24,'sla_low'=>72,'created_at'=>now(),'updated_at'=>now()]);
        $res = $this->post('/admin/sistem/backup',$this->backupData())->assertOk()
            ->assertHeader('Content-Type','application/octet-stream');
        $blob = $res->getContent();
        $this->assertStringStartsWith('HDUSM001',$blob);
        $this->assertStringNotContainsString('Tiket rahasia',$blob);
        $this->assertStringNotContainsString($student->email,$blob);
        $this->assertStringContainsString('.hdb',$res->headers->get('Content-Disposition'));

        $ticket->update(['title'=>'Tiket setelah backup']);
        Storage::disk('local')->put($path,'changed attachment');
        $extra = User::factory()->create(['name'=>'Pengguna baru']);
        DB::table('sessions')->insert(['id'=>'prior-session','user_id'=>$student->id,'payload'=>'','last_activity'=>time()]);
        DB::table('password_reset_tokens')->insert(['email'=>$student->email,'token'=>'old-token']);
        DB::table('system_settings')->where('id',1)->update(['site_name'=>'Nama yang diubah']);
        $this->post('/admin/sistem/restore',$this->restoreData($blob,'password-yang-salah'))
            ->assertSessionHasErrors('restore');
        $this->assertSame('Tiket setelah backup',$ticket->fresh()->title);
        $this->assertDatabaseHas('users',['id'=>$extra->id]);
        $this->assertSame('changed attachment',Storage::disk('local')->get($path));

        $this->post('/admin/sistem/restore',$this->restoreData($blob))->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseMissing('users',['id'=>$extra->id]);
        $this->assertDatabaseMissing('sessions',['id'=>'prior-session']);
        $this->assertDatabaseMissing('password_reset_tokens',['email'=>$student->email]);
        $this->assertNotNull($archive->fresh()->archived_at);
        $restored = $ticket->fresh();
        $this->assertSame('Tiket rahasia',$restored->title);
        $this->assertNotSame($path,$restored->attachment);
        $this->assertSame('%PDF-1.4 backup attachment',Storage::disk('local')->get($restored->attachment));
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('system_settings',['id'=>1,'site_name'=>'Helpdesk Backup']);
        $this->assertDatabaseHas('ticket_events',['ticket_id'=>$ticket->id,'user_id'=>$student->id]);
        $this->post('/login',['login'=>$student->username,'password'=>'password'])->assertRedirect('/dashboard');
        $this->get(route('tickets.show',$restored))->assertOk()->assertSee('Tiket rahasia');
    }

    public function test_backup_restore_are_admin_only_and_require_reauthentication(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/sistem/backup',$this->backupData())->assertForbidden();
        $this->post('/admin/sistem/restore',$this->restoreData('bad data'))->assertForbidden();
        $admin = User::factory()->create(['role'=>'admin']);
        $this->actingAs($admin)->post('/admin/sistem/backup',array_replace($this->backupData(),['current_password'=>'wrong']))
            ->assertSessionHasErrors('current_password');
        $this->post('/admin/sistem/restore',array_replace($this->restoreData('bad data'),['confirmation'=>'NO']))
            ->assertSessionHasErrors('confirmation');
        $this->assertDatabaseHas('users',['id'=>$admin->id]);
    }

    public function test_tampering_is_rejected_and_missing_attachment_fails_closed(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role'=>'admin']);
        $res = $this->actingAs($admin)->post('/admin/sistem/backup',$this->backupData())->assertOk();
        $blob = $res->getContent();
        $blob[strlen($blob)-1] = chr(ord($blob[strlen($blob)-1]) ^ 1);
        $this->post('/admin/sistem/restore',$this->restoreData($blob))->assertSessionHasErrors('restore');
        $this->assertDatabaseHas('users',['id'=>$admin->id]);
        $student = User::factory()->create();
        $student->tickets()->create(['title'=>'Tiket lampiran hilang','description'=>'Deskripsi kendala jaringan.',
            'category_id'=>Category::create(['name'=>'Jaringan'])->id,'priority'=>'medium','attachment'=>'bukti/hilang.pdf','status'=>'open']);
        $this->post('/admin/sistem/backup',$this->backupData())->assertSessionHasErrors('backup');
    }

    public function test_invalid_relations_roll_back_database_and_keep_existing_attachment(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role'=>'admin']);
        $student = User::factory()->create();
        $path = 'bukti/kept.pdf';
        Storage::disk('local')->put($path, 'original');
        $ticket = $student->tickets()->create(['title'=>'Tiket asli','description'=>'Deskripsi kendala jaringan.',
            'category_id'=>Category::create(['name'=>'Jaringan'])->id,'priority'=>'medium','attachment'=>$path,'status'=>'open']);
        $blob = $this->actingAs($admin)->post('/admin/sistem/backup',$this->backupData())->assertOk()->getContent();
        $key = hash_pbkdf2('sha256',self::SECRET,substr($blob,8,16),210000,32,true);
        $data = json_decode(openssl_decrypt(substr($blob,52),'aes-256-gcm',$key,OPENSSL_RAW_DATA,
            substr($blob,24,12),substr($blob,36,16),'HDUSM001'),true);
        $data['tables']['tickets'][0]['category_id'] = 999999;
        $salt = random_bytes(16);
        $nonce = random_bytes(12);
        $key = hash_pbkdf2('sha256',self::SECRET,$salt,210000,32,true);
        $tag = '';
        $cipher = openssl_encrypt(json_encode($data),'aes-256-gcm',$key,OPENSSL_RAW_DATA,$nonce,$tag,'HDUSM001',16);
        $bad = 'HDUSM001'.$salt.$nonce.$tag.$cipher;
        $this->post('/admin/sistem/restore',$this->restoreData($bad))->assertSessionHasErrors('restore');
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('tickets',['id'=>$ticket->id,'attachment'=>$path,'title'=>'Tiket asli']);
        $this->assertSame('original',Storage::disk('local')->get($path));
        $this->assertSame([$path],Storage::disk('local')->allFiles('bukti'));
    }
}
