<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Policies\TicketPolicy;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicLab
{
    public const KEY = 'academic.lab.v2';
    public const CATEGORIES = [1=>'Jaringan',2=>'Perangkat',3=>'Akun'];
    public const ACTORS = ['alya'=>[1,'mahasiswa','Alya (Mahasiswa A)'], 'bima'=>[2,'mahasiswa','Bima (Mahasiswa B)'],
        'admin'=>[3,'admin','Admin latihan'], 'petugas'=>[4,'petugas','Petugas latihan']];
    private const CONNECTION = 'academic_lab';
    private Connection $db;

    // A fresh in-memory database for this request only. The snapshot belongs to
    // the authenticated session. Never change Laravel's default connection.
    public function __construct(private Request $request)
    {
        config(['database.connections.'.self::CONNECTION => ['driver'=>'sqlite','database'=>':memory:', 'prefix'=>'','foreign_key_constraints'=>true]]);
        DB::purge(self::CONNECTION);
        $this->db = DB::connection(self::CONNECTION);
        $this->db->getSchemaBuilder()->create('tickets', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('user_id'); $t->unsignedInteger('assignee_id')->nullable();
            $t->unsignedInteger('category_id'); $t->string('title'); $t->text('description');
            $t->string('priority'); $t->string('status'); $t->text('solution')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        $rows = $request->session()->get(self::KEY, $this->initial());
        if ($rows) $this->db->table('tickets')->insert($rows);
    }

    private function initial(): array
    {
        $now=now()->toDateTimeString();
        return array_map(fn($x)=>['id'=>$x[0],'title'=>$x[1],'priority'=>$x[2],'status'=>$x[3],'category_id'=>$x[4],
            'user_id'=>1,'assignee_id'=>$x[3]==='open'?null:4,'description'=>'Data fiktif laboratorium Helpdesk USM.',
            'solution'=>$x[3]==='resolved'?'Akun latihan telah direset.':null,'created_at'=>$now,'updated_at'=>$now,'deleted_at'=>null], [
            [3,'Wi-Fi ruang kuliah terputus','high','open',1],
            [2,'Proyektor tidak menampilkan gambar','medium','in_progress',2],
            [1,'Akun portal tidak dapat masuk','high','resolved',3],
        ]);
    }

    public function actor(?string $key = null): User
    {
        $key ??= 'alya';
        abort_unless(isset(self::ACTORS[$key]),422,'Pilih peran latihan yang tersedia.');
        [$id,$role,$name]=self::ACTORS[$key];
        $actor=new User;
        $actor->setRawAttributes(['id'=>$id,'role'=>$role,'name'=>$name,'active'=>true]);
        return $actor;
    }

    public function query()
    {
        return Ticket::on(self::CONNECTION);
    }

    public function list(User $actor, array $filter): array
    {
        $query=$this->query()->visibleTo($actor)->filtered($filter)->orderByDesc('id');
        $page=(int)($filter['page']??1);
        $rows=$query->paginate(10,['*'],'page',$page);
        return ['data'=>$rows->getCollection()->map(fn($t)=>$this->item($t))->values(),
            'meta'=>['current_page'=>$page,'last_page'=>$rows->lastPage(),'total'=>$rows->total()]];
    }

    public function item(Ticket $t): array
    {
        return $t->only('id','user_id','assignee_id','category_id','title','description','priority','status','solution')+[
            'number'=>'DEMO-'.$t->id,'category'=>self::CATEGORIES[$t->category_id],
            'status_label'=>Ticket::STATES[$t->status],'priority_label'=>Ticket::PRIORITIES[$t->priority],
            'url'=>route('academic.mvc').'#demo-'.$t->id,
        ];
    }

    public function find(int $id, User $actor, string $ability='view'): Ticket
    {
        $ticket=$this->query()->findOrFail($id);
        $ticket->setRelation('user', $this->actor($ticket->user_id===2?'bima':'alya'));
        abort_unless(app(TicketPolicy::class)->{$ability}($actor,$ticket),403,'Policy tiket latihan menolak akses.');
        return $ticket;
    }

    public function data(Request $r): array
    {
        return $r->validate([
            'title'=>'required|string|min:5|max:120','description'=>'required|string|min:10|max:2000',
            'category_id'=>['required','integer',Rule::in(array_keys(self::CATEGORIES))],
            'priority'=>['required',Rule::in(array_keys(Ticket::PRIORITIES))],
            'user_id'=>'missing','status'=>'missing','assignee_id'=>'missing',
        ]);
    }

    public function create(User $actor, array $data): Ticket
    {
        abort_unless($actor->role==='mahasiswa',403);
        if ($this->query()->withTrashed()->count()>=30) throw ValidationException::withMessages(['title'=>'Batas 30 tiket, reset laboratorium.']);
        $ticket=new Ticket($data+['status'=>'open']);
        $ticket->setConnection(self::CONNECTION);
        $ticket->user_id=$actor->id; $ticket->save(); $this->save();
        return $ticket;
    }

    public function update(int $id, User $actor, array $data): Ticket
    {
        $ticket=$this->find($id,$actor,'update');
        $ticket->update($data); $this->save(); return $ticket;
    }

    public function delete(int $id, User $actor): void
    {
        $this->find($id,$actor,'delete')->delete(); $this->save();
    }

    public function transition(int $id, User $actor, string $action, ?string $solution): Ticket
    {
        $ability=match($action){'assign'=>'assign','start','resolve'=>'handle','close','reopen'=>'confirm'};
        $t=$this->find($id,$actor,$ability);
        if ($action==='assign' && $t->assignee_id!==4) { $t->assignee_id=4; $t->status='assigned'; }
        elseif ($action==='start' && in_array($t->status,['assigned','reopened'],true)) $t->status='in_progress';
        elseif ($action==='resolve' && $t->status==='in_progress') {
            $t->status='resolved'; $t->solution=$solution;
        } elseif ($action==='close' && $t->status==='resolved') $t->status='closed';
        elseif ($action==='reopen' && $t->status==='resolved') { $t->status='reopened'; $t->solution=null; }
        else throw ValidationException::withMessages(['action'=>'Tahap penanganan tidak sesuai.']);
        $t->save(); $this->save(); return $t;
    }

    private function save(): void
    {
        $this->request->session()->put(self::KEY,$this->db->table('tickets')->orderBy('id')->get()->map(fn($row)=>(array)$row)->all());
    }
}
