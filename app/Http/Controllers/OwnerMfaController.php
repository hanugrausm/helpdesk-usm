<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditTrail;
use App\Services\OwnerMfa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OwnerMfaController extends Controller
{
    public function index(Request $r,OwnerMfa $mfa)
    {
        $enabled=$mfa->enabled($r->user()->id);
        $secret=null;
        if(!$enabled){
            $setup=$r->session()->get('owner.mfa.setup');
            if(!$setup || $setup['until']<now()->timestamp){
                $setup=['key'=>Crypt::encryptString($mfa->secret()),'until'=>now()->timestamp+600];
                $r->session()->put('owner.mfa.setup',$setup);
            }
            $secret=Crypt::decryptString($setup['key']);
        }
        return response()->view('admin.mfa',compact('enabled','secret'))->header('Cache-Control','no-store, private');
    }

    public function enable(Request $r,OwnerMfa $mfa)
    {
        $data=$r->validate(['current_password'=>'required|current_password','code'=>'required|string|max:40']);
        abort_if($mfa->enabled($r->user()->id),409,'2FA sudah aktif.');
        $setup=$r->session()->get('owner.mfa.setup');
        if(!$setup || $setup['until']<now()->timestamp) return to_route('admin.mfa')->with('warning','Setup kedaluwarsa. Masukkan kunci baru.');
        $step=$mfa->matchStep(Crypt::decryptString($setup['key']),$data['code']);
        if($step===null) throw ValidationException::withMessages(['code'=>'Kode tidak sesuai atau sudah kedaluwarsa.']);
        $codes=$mfa->enable($r->user()->id,Crypt::decryptString($setup['key']),$step);
        $r->session()->forget('owner.mfa.setup');
        DB::table('sessions')->where('user_id',$r->user()->id)->where('id','!=',$r->session()->getId())->delete();
        $r->session()->regenerate();
        AuditTrail::record('mfa.enabled','owner');
        return response()->view('admin.mfa-recovery',compact('codes'))->header('Cache-Control','no-store, private');
    }

    public function disable(Request $r,OwnerMfa $mfa)
    {
        $data=$r->validate(['current_password'=>'required|current_password','code'=>'required|string|max:40']);
        if(!$mfa->consume($r->user()->id,$data['code'])) throw ValidationException::withMessages(['code'=>'Kode tidak valid atau telah digunakan.']);
        DB::table('owner_mfa')->where('user_id',$r->user()->id)->delete();
        DB::table('sessions')->where('user_id',$r->user()->id)->where('id','!=',$r->session()->getId())->delete();
        $r->session()->regenerate();
        AuditTrail::record('mfa.disabled','owner');
        return to_route('admin.mfa')->with('success','2FA dinonaktifkan.');
    }

    public function challenge(Request $r)
    {
        if(!$this->pending($r)) return to_route('login')->with('warning','Verifikasi kedaluwarsa. Masuk ulang.');
        return response()->view('auth.mfa')->header('Cache-Control','no-store, private');
    }

    private function pending(Request $r): ?User
    {
        $pending=$r->session()->get('owner.mfa.pending');
        if(!$pending || $pending['until']<now()->timestamp || $pending['attempts']>=5) return null;
        $u=User::where('role','owner')->where('active',true)->whereNull('archived_at')->find($pending['id']);
        return $u && hash_equals($pending['password_version'],hash('sha256',$u->password))?$u:null;
    }

    public function verify(Request $r,OwnerMfa $mfa)
    {
        $user=$this->pending($r);
        if(!$user) return to_route('login')->with('warning','Verifikasi kedaluwarsa. Masuk ulang.');
        $data=$r->validate(['code'=>'required|string|max:40']);
        $pending=$r->session()->get('owner.mfa.pending');
        $pending['attempts']++;
        $r->session()->put('owner.mfa.pending',$pending);
        if(!$mfa->consume($user->id,$data['code'])){
            if($pending['attempts']>=5){
                $r->session()->forget('owner.mfa.pending');
                return to_route('login')->with('warning','Batas percobaan tercapai. Masuk ulang.');
            }
            throw ValidationException::withMessages(['code'=>'Kode tidak valid atau sudah digunakan.']);
        }
        $r->session()->forget('owner.mfa.pending');
        Auth::login($user);
        $r->session()->regenerate();
        AuditTrail::record('mfa.login','owner');
        return to_route('dashboard');
    }
}
