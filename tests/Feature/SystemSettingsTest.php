<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SystemSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return [
            'site_name' => 'Helpdesk TI Kampus', 'session_lifetime' => 35, 'expire_on_close' => 1,
            'sla_high' => 2, 'sla_medium' => 12, 'sla_low' => 48, 'announcement' => 'Pemeliharaan terjadwal.',
        ];
    }

    public function test_only_admin_can_read_or_change_settings(): void
    {
        $this->get('/admin/sistem')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/sistem')->assertRedirect('/dashboard');
        $this->put('/admin/sistem', $this->data())->assertForbidden();
        $this->actingAs(User::factory()->create(['role'=>'petugas']))->put('/admin/sistem', $this->data())->assertForbidden();
        $this->assertDatabaseCount('system_settings',0);
    }

    public function test_settings_apply_to_ui_session_and_new_ticket_deadlines(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $student = User::factory()->create();
        $input = ['title'=>'Kendala koneksi jaringan','description'=>'Jaringan Wi-Fi tidak tersedia.','priority'=>'high',
            'category_id'=>Category::create(['name'=>'Jaringan'])->id];
        $this->actingAs($student)->post('/tickets',$input)->assertRedirect();
        $old = Ticket::sole();
        $this->assertEquals(8, $old->created_at->diffInHours($old->due_at));
        $this->actingAs($admin)->get('/admin/sistem')->assertOk()->assertSee('Backup data')->assertSee('Pemulihan data');
        $this->put('/admin/sistem',$this->data()+['extra'=>'ignore'])->assertSessionHas('success');
        $this->get('/admin/sistem')->assertOk()->assertSee('Helpdesk TI Kampus')->assertSee('Pemeliharaan terjadwal.');
        $this->assertSame(35, config('session.lifetime'));
        $this->assertTrue(config('session.expire_on_close'));
        $this->assertEquals(8, $old->fresh()->created_at->diffInHours($old->fresh()->due_at));
        $this->actingAs($student)->post('/tickets',$input)->assertRedirect();
        $new = Ticket::latest('id')->first();
        $this->assertEquals(2, $new->created_at->diffInHours($new->due_at));
        $this->put(route('tickets.update',$old), $input)->assertRedirect();
        $this->assertEquals(8, $old->fresh()->created_at->diffInHours($old->fresh()->due_at));
        $this->get('/panduan')->assertSee('prioritas tinggi 2 jam');
    }

    public function test_invalid_settings_are_not_saved(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'admin']))
            ->put('/admin/sistem',array_replace($this->data(),['session_lifetime'=>0,'sla_medium'=>1]))
            ->assertSessionHasErrors(['session_lifetime','sla_medium']);
        $this->assertDatabaseCount('system_settings',0);
    }
}
