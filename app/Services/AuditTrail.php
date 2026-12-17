<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditTrail
{
    public static function record(string $action, ?string $target=null, array $changes=[], ?User $actor=null): void
    {
        $actor ??= auth()->user();
        if (!$actor || !Schema::hasTable('audit_events')) return;
        // No credentials, tokens, ticket text, form payloads or MFA secrets.
        DB::table('audit_events')->insert([
            'actor'=>mb_substr($actor->username??('ID '.$actor->id),0,100),
            'actor_role'=>$actor->role,'action'=>$action,'target'=>$target,
            'changes'=>$changes?json_encode($changes,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE):null,'created_at'=>now(),
        ]);
        // Bounded volume usage. Keep the newest 5,000 events.
        $boundary=DB::table('audit_events')->orderByDesc('id')->offset(4999)->limit(1)->value('id');
        if ($boundary) DB::table('audit_events')->where('id','<',$boundary)->delete();
    }

    public static function model(Model $model, string $kind, string $event): void
    {
        if ($model->getConnectionName()!==null && $model->getConnectionName()!==config('database.default')) return;
        if (!auth()->check()) return;
        $fields=match($kind){
            'user'=>['role','active','archived_at','name','username','email','password','program_studi'],
            'ticket'=>['status','priority','category_id','user_id','assignee_id','title','description','attachment','location','rating','due_at','resolved_at','deleted_at'],
            'category'=>['name'],
            default=>[],
        };
        $safe=['role','active','status','priority','category_id','user_id','assignee_id','rating'];
        $changes=[];
        foreach($fields as $field){
            if ($event==='created' ? $model->getAttribute($field)!==null : $model->wasChanged($field)) {
                $changes[$field]=in_array($field,$safe,true)?['from'=>$event==='created'?null:$model->getRawOriginal($field),'to'=>$model->getAttribute($field)]:'changed';
            }
        }
        if ($event==='updated' && !$changes) return;
        self::record($kind.'.'.$event,$kind.' #'.$model->getKey(),$changes);
    }
}
