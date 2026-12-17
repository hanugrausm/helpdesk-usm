<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class OwnerMfa
{
    private const ALPHABET='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function secret(): string
    {
        $bits='';
        foreach(str_split(random_bytes(20)) as $byte) $bits.=str_pad(decbin(ord($byte)),8,'0',STR_PAD_LEFT);
        $key='';
        foreach(str_split($bits,5) as $group) $key.=self::ALPHABET[bindec($group)];
        return $key;
    }

    public function code(string $secret,int $step): string
    {
        $bits='';
        foreach(str_split($secret) as $char) {
            $index=strpos(self::ALPHABET,$char);
            if($index===false) throw new \InvalidArgumentException('Invalid secret');
            $bits.=str_pad(decbin($index),5,'0',STR_PAD_LEFT);
        }
        $key='';
        foreach(str_split($bits,8) as $chunk) if(strlen($chunk)===8) $key.=chr(bindec($chunk));
        $hash=hash_hmac('sha1',pack('N2',intdiv($step,4294967296),$step%4294967296),$key,true);
        $offset=ord(substr($hash,-1))&15;
        $value=unpack('N',substr($hash,$offset,4))[1]&0x7fffffff;
        return str_pad((string)($value%1000000),6,'0',STR_PAD_LEFT);
    }

    public function matchStep(string $secret,string $code,?int $last=null): ?int
    {
        if(!preg_match('/^\d{6}$/D',$code)) return null;
        $step=intdiv(now()->timestamp,30);
        foreach([$step,$step-1,$step+1] as $candidate){
            if(($last===null || $candidate>$last) && hash_equals($this->code($secret,$candidate),$code)) return $candidate;
        }
        return null;
    }

    public function enabled(int $userId): bool
    {
        return DB::table('owner_mfa')->where('user_id',$userId)->exists();
    }

    public function enable(int $id,string $secret,int $step): array
    {
        $codes=[]; $hashes=[];
        for($i=0;$i<8;$i++){
            $raw=strtoupper(bin2hex(random_bytes(16)));
            $codes[]=implode('-',str_split($raw,8));
            $hashes[]=hash('sha256',$raw);
        }
        DB::table('owner_mfa')->insert(['user_id'=>$id,'secret'=>Crypt::encryptString($secret),
            'recovery_hashes'=>json_encode($hashes,JSON_THROW_ON_ERROR),'last_step'=>$step,'created_at'=>now(),'updated_at'=>now()]);
        return $codes;
    }

    public function consume(int $id,string $input): bool
    {
        return DB::transaction(function() use($id,$input){
            $row=DB::table('owner_mfa')->where('user_id',$id)->lockForUpdate()->first();
            if(!$row) return false;
            try {
                $step=$this->matchStep(Crypt::decryptString($row->secret),trim($input),$row->last_step===null?null:(int)$row->last_step);
            } catch(\Throwable) {return false;}
            $query=DB::table('owner_mfa')->where('user_id',$id)->where('secret',$row->secret);
            if($step!==null){
                $query->where('last_step',$row->last_step);
                return $query->update(['last_step'=>$step,'updated_at'=>now()])===1;
            }
            $normalized=strtoupper(str_replace(['-',' '],'',trim($input)));
            if(!preg_match('/^[A-F0-9]{32}$/D',$normalized)) return false;
            $hash=hash('sha256',$normalized);
            $hashes=json_decode($row->recovery_hashes,true,512,JSON_THROW_ON_ERROR);
            foreach($hashes as $k=>$value) if(hash_equals($value,$hash)){
                unset($hashes[$k]);
                return $query->where('recovery_hashes',$row->recovery_hashes)->update(['recovery_hashes'=>json_encode(array_values($hashes),JSON_THROW_ON_ERROR),'updated_at'=>now()])===1;
            }
            return false;
        });
    }
}
