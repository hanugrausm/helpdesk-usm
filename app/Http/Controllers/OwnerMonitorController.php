<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerMonitorController extends Controller
{
    public function audit(Request $request)
    {
        $f=$request->validate(['q'=>'nullable|string|max:100']);
        $q=$f['q']??'';
        $events=DB::table('audit_events')->when($q!=='',fn($query)=>$query->where(fn($x)=>$x->where('actor','like',"%$q%")->orWhere('action','like',"%$q%")->orWhere('target','like',"%$q%")))
            ->orderByDesc('id')->paginate(25)->withQueryString();
        return view('admin.audit',compact('events','q'));
    }

    public function health()
    {
        $dbOk=false; $size=null; $counts=[];
        try {
            DB::select('SELECT 1');
            $dbOk=true;
            foreach(['users','tickets','access_logs','audit_events'] as $table) $counts[$table]=DB::table($table)->count();
            $path=config('database.connections.sqlite.database');
            if(config('database.default')==='sqlite' && is_string($path) && is_file($path)) $size=filesize($path);
        } catch(\Throwable) {}
        $root=config('filesystems.disks.local.root',storage_path('app/private'));
        return view('admin.health',[
            'dbOk'=>$dbOk,'counts'=>$counts,'dbSize'=>$size,
            'diskFree'=>@disk_free_space($root)?:null,'diskTotal'=>@disk_total_space($root)?:null,
            'writable'=>is_writable($root),
            'laravel'=>app()->version(),'php'=>PHP_VERSION,'session'=>config('session.driver'),
        ]);
    }
}
