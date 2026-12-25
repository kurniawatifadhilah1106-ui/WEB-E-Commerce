<?php
declare(strict_types=1);
namespace App\Libraries;

/** Strict allowlist for assistant tool/function calls; never evaluates model-provided code or SQL. */
final class AiFunctionRegistry
{
    public function invoke(int $userId, string $name, array $arguments=[]): array
    {
        $allowed=['my_recent_orders','my_order_status','my_profile'];
        $status='ditolak';$result=[];
        try {
            if (!in_array($name,$allowed,true)) throw new \DomainException('Fungsi tidak terdaftar.');
            if ($userId<1) throw new \DomainException('Pengguna harus masuk.');
            $db=db_connect();
            if ($name==='my_profile') {
                $row=$db->table('pengguna')->select('nama,email')->where(['id'=>$userId,'aktif'=>1])->get()->getRowArray();
                if(!$row)throw new \DomainException('Profil tidak ditemukan.');
                $result=['source'=>'pengguna','data'=>$row];
            } else {
                $context=(new AiContextService())->answerableContext($userId,$name,$arguments);
                $result=['source'=>$context['source'],'data'=>$context['rows']];
            }
            $status='berhasil';
        } catch (\Throwable $e) {
            $result=['error'=>$e instanceof \DomainException ? $e->getMessage() : 'Fungsi gagal diproses.'];
        }
        db_connect()->table('ai_function_call_log')->insert([
            'pengguna_id'=>$userId>0?$userId:null,'nama_fungsi'=>substr($name,0,80),
            'hash_parameter'=>hash('sha256',json_encode($arguments,JSON_UNESCAPED_UNICODE|JSON_PARTIAL_OUTPUT_ON_ERROR) ?: '{}'),
            'status'=>$status,'created_at'=>date('Y-m-d H:i:s'),
        ]);
        return ['status'=>$status,'result'=>$result];
    }
}
