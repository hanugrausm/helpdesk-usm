<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use App\Services\SystemSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SystemController extends Controller
{
    public function index()
    {
        return view('admin.system', ['settings' => SystemSettings::current()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(SystemSettings::rules());
        $before=SystemSettings::current();
        $now = now();
        DB::table('system_settings')->upsert([$data + ['id' => 1, 'created_at' => $now, 'updated_at' => $now]], ['id'],
            [...array_keys($data), 'updated_at']);

        \App\Services\AuditTrail::record('system.updated','system_settings',collect($data)->filter(fn($v,$k)=>(string)$v!==(string)($before[$k]??''))->map(fn($v,$k)=>in_array($k,['session_lifetime','expire_on_close','sla_high','sla_medium','sla_low'],true)?['from'=>$before[$k]??null,'to'=>$v]:'changed')->all());
        return back()->with('success', 'Pengaturan sistem disimpan.');
    }

    public function backup(Request $request, BackupService $backup)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'max:128', 'confirmed'],
        ]);
        $this->verifyMfa($request);
        try {
            $content = $backup->create($data['password']);
        } catch (Throwable $e) {
            return back()->withErrors(['backup' => $this->safeMessage($e)]);
        }

        \App\Services\AuditTrail::record('backup.created','backup');
        return response($content, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="helpdesk-backup-'.now()->format('Ymd-His').'.hdb"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function restore(Request $request, BackupService $backup)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'max:128'],
            'backup_file' => ['required', 'file', 'max:12289'],
            'confirmation' => ['required', 'in:PULIHKAN'],
            'acknowledgement' => ['accepted'],
        ]);
        $this->verifyMfa($request);
        try {
            $blob = file_get_contents($data['backup_file']->getRealPath());
            if (! is_string($blob)) {
                throw new RuntimeException('File backup tidak bisa dibaca.');
            }
            $backup->restore($blob, $data['password']);
        } catch (Throwable $e) {
            return back()->withErrors(['restore' => $this->safeMessage($e)]);
        }

        \App\Services\AuditTrail::record('backup.restored','backup');
        $request->attributes->set('restored_backup', true);
        Auth::guard()->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('success', 'Backup dipulihkan. Masuk menggunakan kredensial yang terdapat dalam backup.');
    }

    private function verifyMfa(Request $request): void
    {
        $mfa=app(\App\Services\OwnerMfa::class);
        if ($mfa->enabled($request->user()->id)) {
            $data=$request->validate(['code'=>'required|string|max:40']);
            if (!$mfa->consume($request->user()->id,$data['code'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['code'=>'Kode 2FA tidak valid atau telah digunakan.']);
            }
        }
    }

    private function safeMessage(Throwable $error): string
    {
        return get_class($error) === RuntimeException::class
            ? $error->getMessage()
            : 'Operasi gagal karena data atau penyimpanan tidak valid. Periksa file dan kapasitas penyimpanan, lalu coba lagi.';
    }
}
