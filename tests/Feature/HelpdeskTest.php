<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelpdeskTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    private User $other;

    private User $student;

    private array $input;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->agent = User::factory()->create(['role' => 'petugas']);
        $this->other = User::factory()->create(['role' => 'petugas']);
        $this->student = User::factory()->create();
        $this->input = [
            'title' => 'Internet gagal tersambung',
            'category_id' => Category::create(['name' => 'Jaringan'])->id,
            'priority' => 'high', 'description' => 'Wi-Fi tidak terhubung sejak pagi.',
        ];
    }

    private function openTicket(): Ticket
    {
        $this->actingAs($this->student)->post('/tickets', $this->input)->assertSessionHasNoErrors()->assertRedirect();

        return Ticket::latest('id')->firstOrFail();
    }

    public function test_slide_11_guest_student_staff_and_admin(): void
    {
        $this->get('/admin-panel')->assertRedirect('/login');
        foreach ([$this->student, $this->agent] as $viewer) {
            $this->actingAs($viewer)->get('/admin-panel')->assertRedirect('/dashboard')->assertSessionHas('warning');
            $this->getJson('/admin-panel')->assertForbidden();
            $this->get('/admin/laporan/csv')->assertRedirect('/dashboard');
            $this->post('/admin/kategori', ['name' => 'Percobaan'])->assertForbidden();
        }
        $this->actingAs($this->admin)->get('/admin-panel')->assertOk()->assertSee('Ringkasan layanan');
        $this->assertDatabaseHas('access_logs', ['route' => 'admin.panel', 'user_id' => $this->student->id, 'status' => 302]);
        $this->assertDatabaseHas('access_logs', ['route' => 'admin.panel', 'user_id' => $this->admin->id, 'status' => 200]);
    }

    public function test_staff_can_only_see_assigned_tickets_and_cannot_submit(): void
    {
        $t = $this->openTicket();
        $this->actingAs($this->admin)->patch("/admin/tickets/$t->id/tugaskan", ['assignee_id' => $this->agent->id])->assertRedirect();
        $this->actingAs($this->agent)->getJson('/api/tickets')->assertJsonCount(1, 'data');
        $this->actingAs($this->other)->getJson('/api/tickets')->assertJsonCount(0, 'data');
        $this->get("/tickets/$t->id")->assertForbidden();
        $this->getJson("/api/tickets/$t->id")->assertForbidden();
        $this->postJson('/api/tickets', $this->input)->assertForbidden();
        $this->patch("/tickets/$t->id/proses", ['action' => 'start'])->assertForbidden();
        $this->post("/tickets/$t->id/komentar", ['comment' => 'Salah tiket'])->assertForbidden();
        $this->actingAs($this->admin)->patch("/admin/tickets/$t->id/tugaskan", ['assignee_id' => $this->other->id])->assertRedirect();
        $this->actingAs($this->agent)->get("/tickets/$t->id")->assertForbidden();
        $this->assertSame(0, $this->agent->alerts()->count());
    }

    public function test_end_to_end_resolution_reopening_and_rating(): void
    {
        $t = $this->openTicket();
        $url = "/tickets/$t->id";
        $this->assertSame(8, (int) $t->created_at->diffInHours($t->due_at));
        $this->patch("/admin$url/tugaskan", ['assignee_id' => $this->agent->id])->assertForbidden();
        $this->actingAs($this->admin)->patch("/admin$url/tugaskan", ['assignee_id' => $this->student->id])->assertSessionHasErrors('assignee_id');
        $this->patch("/admin$url/tugaskan", ['assignee_id' => $this->agent->id])->assertRedirect($url);
        $this->assertSame('assigned', $t->fresh()->status);
        $this->actingAs($this->student)->put($url, $this->input)->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->post("$url/konfirmasi", ['action' => 'close'])->assertForbidden();
        $solution = ['action' => 'resolve', 'solution' => 'Sudah diperbaiki dan diuji.'];
        $this->actingAs($this->agent)->patch("$url/proses", $solution)->assertSessionHasErrors('action');
        $this->post("$url/komentar", ['comment' => 'Sedang diperiksa'])->assertRedirect($url);
        foreach (['reopen', 'close'] as $action) {
            $this->actingAs($this->agent)->patch("$url/proses", ['action' => 'start'])->assertRedirect($url);
            $this->assertSame('in_progress', $t->fresh()->status);
            $this->patch("$url/proses", ['action' => 'resolve'])->assertSessionHasErrors('solution');
            $this->patch("$url/proses", $solution)->assertRedirect($url);
            $this->assertSame('resolved', $t->fresh()->status);
            $this->actingAs($this->student)->get($url)->assertOk()->assertSee('Sudah diperbaiki')->assertSee('Sedang diperiksa');
            $this->post("$url/konfirmasi", ['action' => 'reopen'])->assertSessionHasErrors('reason');
            $this->post("$url/konfirmasi", ['action' => $action, 'rating' => 5, 'reason' => 'Koneksi masih terputus'])->assertRedirect($url);
            $this->assertSame($action === 'reopen' ? 'reopened' : 'closed', $t->fresh()->status);
        }
        $this->assertSame(5, $t->fresh()->rating);
        $this->post("$url/komentar", ['comment' => 'setelah ditutup'])->assertForbidden();
        $this->assertGreaterThan(0, $this->student->alerts()->count());
        $this->post('/notifikasi/dibaca')->assertRedirect();
        $this->assertSame(0, $this->student->alerts()->whereNull('read_at')->count());
        $this->assertGreaterThan(0, $this->admin->alerts()->whereNull('read_at')->count());
    }

    public function test_private_evidence_and_type_validation(): void
    {
        Storage::fake('local');
        $this->actingAs($this->student)->post('/tickets', $this->input + ['attachment' => UploadedFile::fake()->create('note.txt', 4, 'text/plain')])->assertSessionHasErrors('attachment');
        $this->post('/tickets', $this->input + ['attachment' => UploadedFile::fake()->create('foto.png', 5000, 'image/png')])->assertSessionHasErrors('attachment');
        $this->post('/tickets', $this->input + ['attachment' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')])->assertRedirect();
        $ticket = Ticket::sole();
        Storage::disk('local')->assertExists($ticket->attachment);
        $this->get("/tickets/$ticket->id/lampiran")->assertDownload();
        $this->actingAs(User::factory()->create())->get("/tickets/$ticket->id/lampiran")->assertForbidden();
        $this->actingAs($this->other)->get("/tickets/$ticket->id/lampiran")->assertForbidden();
    }

    public function test_search_includes_the_second_page_but_only_in_scope(): void
    {
        $first = $this->openTicket();
        for ($i = 0; $i < 12; $i++) {
            $this->student->tickets()->create(['title' => 'Gangguan lain '.$i, 'status' => 'open'] + $this->input);
        }
        User::factory()->create()->tickets()->create($this->input + ['status' => 'open']);
        $this->getJson('/api/tickets?page=2')->assertJsonCount(3, 'data')->assertJsonPath('meta.total', 13);
        $this->getJson('/api/tickets?q=Internet&priority=high&status=open')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $first->id);
        $this->get('/tickets?q='.$first->number())->assertSee($first->title);
        $this->get('/tickets?page=2')->assertOk()->assertSee($first->title);
    }

    public function test_account_controls_and_category_in_use(): void
    {
        $this->openTicket();
        $this->actingAs($this->admin)->delete('/admin/kategori/'.$this->input['category_id'])->assertSessionHas('warning');
        $this->put('/admin/pengguna/'.$this->admin->id, [])->assertForbidden();
        $this->put('/admin/pengguna/'.$this->student->id, ['active' => 0, 'role' => 'mahasiswa', 'name' => 'Alya'])->assertSessionHasErrors('role');
        $this->post('/admin/pengguna', ['name' => 'Teknisi', 'email' => 'baru@example.test', 'password' => 'Pengujian123', 'role' => 'petugas'])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'baru@example.test', 'role' => 'petugas']);
        $this->put('/admin/pengguna/'.$this->other->id, ['active' => 0, 'role' => 'petugas', 'name' => 'Sari'])->assertRedirect();
        $this->actingAs($this->other->fresh())->get('/petugas')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_and_logout(): void
    {
        $this->post('/login', ['email' => $this->student->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->student);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_admin_report_export_respects_period(): void
    {
        $t = $this->openTicket();
        $day = now()->toDateString();
        $response = $this->actingAs($this->admin)->get("/admin/laporan/csv?from=$day&to=$day");
        $response->assertOk()->assertDownload();
        $this->assertStringContainsString($t->number(), $response->streamedContent());
        $this->assertStringNotContainsString($t->number(), $this->get('/admin/laporan/csv?from=2020-01-01&to=2020-01-02')->streamedContent());
    }

    public function test_demo_views_and_seed_are_repeatable(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('tickets', 0);
        $this->openTicket();
        foreach (['/dashboard', '/tickets', '/tickets/create', '/profil', '/mvp', '/mvvm', '/notifikasi', '/panduan'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs($this->agent)->get('/petugas')->assertOk();
        $this->actingAs($this->admin);
        foreach (['/admin-panel', '/admin/pengguna', '/admin/kategori', '/admin/laporan'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->getJson('/admin/log')->assertForbidden();
        $this->actingAs(User::factory()->create(['role'=>'owner']))->get('/admin/log')->assertOk();
    }
}
