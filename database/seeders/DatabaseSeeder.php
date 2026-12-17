<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $online = app()->environment('production');
        if ($online && ! config('helpdesk.online_seed')) {
            $this->command?->warn('Seeder publik tidak diaktifkan.');

            return;
        }
        if (! $online && ! app()->environment(['local', 'testing'])) {
            return;
        }
        // Hanya isi instalasi online baru. Redeploy tidak mengubah akun/data.
        if ($online && (User::exists() || Ticket::withTrashed()->exists())) {
            return;
        }
        $passwords = config('helpdesk.demo_passwords');
        if ($online && (count(array_filter($passwords, fn ($p) => is_string($p) && strlen($p) >= 20 && strlen($p) <= 72)) !== 5
            || count(array_unique($passwords)) !== 5)) {
            throw new \RuntimeException('Siapkan lima sandi online unik (20–72 karakter) dengan generator lokal.');
        }
        DB::transaction(function () use ($online, $passwords) {
            $new = ! User::exists() && ! Ticket::withTrashed()->exists();
            $accounts = [
                ['admin', 'Raka Pradana', 'owner', null],
                ['petugas', 'Dimas Putra', 'petugas', null],
                ['sari', 'Sari Wijaya', 'petugas', null],
                ['alya', 'Alya Prameswari', 'mahasiswa', 'Teknik Informatika'],
                ['bima', 'Bima Santoso', 'mahasiswa', 'Sistem Informasi'],
            ];
            foreach ($accounts as [$key,$name,$role,$program]) {
                $user = User::firstOrNew(['email' => $key.'@example.test']);
                if (! $user->exists) {
                    $user->name = $name;
                    $user->role = $role;
                    $user->program_studi = $program;
                    $user->password = Hash::make($online ? $passwords[$key] : 'Latihan-123!');
                    $user->save();
                }
                $users[$key] = $user;
            }
            User::provisionLecturer();
            foreach (['Jaringan', 'Perangkat', 'Akun', 'Layanan Akademik Digital'] as $name) {
                $categories[] = Category::firstOrCreate(['name' => $name]);
            }
            if (! $new) {
                return;
            }
            // Data contoh hanya untuk basis data kosong.
            $topics = [
                ['Wi-Fi kampus terputus di ruang kuliah', 0, 'Gedung A · 302', 'Jaringan terputus setiap beberapa menit saat perkuliahan.', 'Titik akses sudah dikonfigurasi ulang dan koneksi diuji selama 30 menit.'],
                ['Proyektor tidak mendeteksi laptop', 1, 'Gedung B · 204', 'Layar tetap hitam setelah kabel HDMI terpasang.', 'Kabel HDMI diganti dan sumber masukan disetel ke HDMI 1.'],
                ['KRS gagal menyimpan mata kuliah', 3, 'Portal akademik', 'Pilihan mata kuliah hilang setelah menekan tombol simpan.', 'Sinkronisasi data kelas sudah dijalankan. Silakan cek kembali daftar KRS.'],
                ['Email kampus gagal masuk', 2, 'Layanan surel', 'Akun ditolak saat masuk meskipun sandi sudah diubah.', 'Akun telah diaktifkan kembali dan tautan pengaturan sandi telah dikirim.'],
                ['Komputer praktikum tidak menyala', 1, 'Lab Komputer 2', 'Lampu indikator mati setelah tombol daya ditekan.', 'Konektor daya sudah diperbaiki dan perangkat berhasil dinyalakan.'],
                ['Internet lambat saat mengakses jurnal', 0, 'Perpustakaan', 'Akses koleksi jurnal sangat lambat di jaringan nirkabel.', 'Kanal jaringan diubah untuk mengurangi interferensi.'],
                ['Jadwal kuliah belum diperbarui', 3, 'Portal akademik', 'Jadwal lama masih muncul setelah perpindahan kelas.', 'Data kelas terbaru sudah disinkronkan ke portal.'],
                ['Akun e-learning terkunci', 2, 'E-learning', 'Halaman masuk menampilkan pemberitahuan akun terkunci.', 'Kunci akun dilepas dan petunjuk pemulihan dikirim melalui surel.'],
                ['Koneksi LAN tidak terdeteksi', 0, 'Lab Komputer 1', 'Ikon jaringan menunjukkan kabel tidak tersambung.', 'Port jaringan dan kabel penghubung sudah diganti.'],
                ['Suara mikrofon terputus-putus', 1, 'Auditorium', 'Suara hilang saat mikrofon dipakai dari tengah ruangan.', 'Baterai dan frekuensi penerima sudah disesuaikan.'],
                ['Lupa akses portal mahasiswa', 2, 'Portal akademik', 'Tautan pemulihan belum diterima di email terdaftar.', 'Email pemulihan dikirim kembali ke alamat terdaftar.'],
                ['Transkrip sementara gagal diunduh', 3, 'Portal akademik', 'Tombol unduh membuka halaman kosong di dua browser.', 'Layanan pembuatan dokumen diperbarui dan file berhasil dibuat.'],
            ];
            $states = ['open', 'assigned', 'in_progress', 'resolved', 'closed', 'reopened', 'open', 'in_progress', 'closed', 'assigned', 'resolved', 'closed'];
            $ages = [0, 0, 0, 0, 1, 1, 2, 2, 2, 2, 2, 3, 3, 3, 4, 4, 4, 4, 4, 4, 5, 5, 5, 5, 6, 6, 6, 6, 6, 7, 7, 8, 8, 9, 9, 10];
            foreach ($ages as $i => $age) {
                [$title,$category,$location,$description,$solution] = $topics[match ($i) {
                    12, 17, 23 => 0, 14, 24 => 5, 26 => 1, default => ($i + intdiv($i, 12) * 5) % 12
                }];
                $owner = $users[$i % 3 === 2 ? 'bima' : 'alya'];
                $agent = $users[$i % 4 === 1 ? 'sari' : 'petugas'];
                $state = $states[($i + intdiv($i, 12)) % 12];
                $priority = ['high', 'medium', 'low', 'medium', 'high'][$i % 5];
                $time = now()->subDays($age)->subMinutes(30 + $i * 6);
                $ticket = $owner->tickets()->make(compact('title', 'location', 'description', 'priority'));
                $ticket->category_id = $categories[$category]->id;
                $ticket->status = $state;
                $ticket->created_at = $time;
                $ticket->due_at = $time->copy()->addHours(Ticket::HOURS[$priority]);
                if ($state !== 'open') {
                    $ticket->assignee_id = $agent->id;
                }
                $events = [[$owner, 'Tiket dibuat', null, 0]];
                if ($state !== 'open') {
                    $events[] = [$users['admin'], 'Petugas ditugaskan', $agent->name, 5];
                }
                if (! in_array($state, ['open', 'assigned'])) {
                    $events[] = [$agent, 'Penanganan dimulai', null, 10];
                }
                if (in_array($state, ['resolved', 'closed', 'reopened'])) {
                    $events[] = [$agent, 'Solusi diberikan', $solution, 20];
                    if ($state !== 'reopened') {
                        $ticket->resolved_at = $time->copy()->addMinutes(20);
                    }
                }
                if ($state === 'closed') {
                    $ticket->rating = 4 + $i % 2;
                    $events[] = [$owner, 'Tiket ditutup', "Penilaian layanan {$ticket->rating}/5", 25];
                }
                if ($state === 'reopened') {
                    $events[] = [$owner, 'Tiket dibuka kembali', 'Masalah muncul lagi setelah dicoba ulang.', 25];
                    $ticket->due_at = $ticket->due_at->addMinutes(25);
                }
                $ticket->updated_at = $time->copy()->addMinutes(end($events)[3]);
                $ticket->save();
                foreach ($events as [$actor,$label,$message,$minutes]) {
                    $event = $ticket->events()->make(['user_id' => $actor->id, 'label' => $label, 'message' => $message]);
                    $event->created_at = $event->updated_at = $time->copy()->addMinutes($minutes);
                    $event->save();
                }
                if ($i < 4) {
                    $recipient = match ($state) {
                        'open' => $users['admin'],'resolved' => $owner,default => $agent
                    };
                    $alert = $recipient->alerts()->make(['ticket_id' => $ticket->id, 'message' => $ticket->number().' · '.$label]);
                    $alert->created_at = $alert->updated_at = $ticket->updated_at;
                    $alert->save();
                }
            }
        });
    }
}
