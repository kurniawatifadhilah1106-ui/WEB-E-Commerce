<?php
declare(strict_types=1);
namespace App\Libraries;

/** Human review workflow for AI labels and high-risk proposed actions. */
final class AiReviewService
{
    private function isReviewer(int $userId): bool
    {
        $row=db_connect()->table('pengguna')->select('peran,aktif')->where('id',$userId)->get()->getRowArray();
        return $row && (int)$row['aktif']===1 && in_array($row['peran'],['admin','admin_utama'],true);
    }

    public function proposeLabel(string $entityType,int $entityId,string $label): int
    {
        if(!preg_match('/^[a-z][a-z0-9_]{1,59}$/',$entityType)||$entityId<1||trim($label)==='')throw new \InvalidArgumentException('Usulan label tidak valid.');
        $db=db_connect();$db->table('ai_label_usulan')->insert(['jenis_entitas'=>$entityType,'entitas_id'=>$entityId,'label_usulan'=>mb_substr(trim($label),0,120),'status'=>'menunggu','created_at'=>date('Y-m-d H:i:s')]);
        return (int)$db->insertID();
    }

    public function reviewLabel(int $suggestionId,int $reviewerId,string $decision,?string $finalLabel=null,?string $reason=null): bool
    {
        if(!$this->isReviewer($reviewerId))throw new \DomainException('Hanya admin aktif yang dapat meninjau label.');
        if(!in_array($decision,['diterima','dikoreksi','ditolak'],true))throw new \InvalidArgumentException('Keputusan label tidak valid.');
        if($decision==='dikoreksi'&&trim((string)$finalLabel)==='')throw new \InvalidArgumentException('Label hasil koreksi wajib diisi.');
        $db=db_connect();$row=$db->table('ai_label_usulan')->where(['id'=>$suggestionId,'status'=>'menunggu'])->get()->getRowArray();
        if(!$row)return false;
        return $db->table('ai_label_usulan')->where(['id'=>$suggestionId,'status'=>'menunggu'])->update([
            'label_final'=>$decision==='diterima'?(string)$row['label_usulan']:($decision==='dikoreksi'?mb_substr(trim((string)$finalLabel),0,120):null),
            'status'=>$decision,'pengoreksi_id'=>$reviewerId,'alasan_koreksi'=>mb_substr(trim((string)$reason),0,500),'corrected_at'=>date('Y-m-d H:i:s'),
        ]);
    }

    public function requestAction(int $userId,string $action,array $payload,string $risk): array
    {
        if($userId<1||trim($action)==='')throw new \InvalidArgumentException('Permintaan tindakan tidak valid.');
        $hash=hash('sha256',json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_PARTIAL_OUTPUT_ON_ERROR)?:'{}');
        $needsReview=AiGovernance::requiresHumanApproval($risk);
        $db=db_connect();$db->table('ai_persetujuan_tindakan')->insert([
            'pengguna_id'=>$userId,'tindakan'=>substr($action,0,100),'hash_payload'=>$hash,'tingkat_risiko'=>substr($risk,0,20),
            'status'=>$needsReview?'menunggu':'disetujui','created_at'=>date('Y-m-d H:i:s'),
        ]);
        return ['id'=>(int)$db->insertID(),'status'=>$needsReview?'menunggu':'disetujui','payload_hash'=>$hash];
    }

    public function decideAction(int $requestId,int $reviewerId,string $decision,string $reason): bool
    {
        if(!$this->isReviewer($reviewerId))throw new \DomainException('Hanya admin aktif yang dapat menyetujui tindakan.');
        if(!in_array($decision,['disetujui','ditolak'],true)||mb_strlen(trim($reason))<5)throw new \InvalidArgumentException('Keputusan dan alasan minimal lima karakter wajib diisi.');
        $db=db_connect();$db->transBegin();
        $request=$db->query("SELECT * FROM ai_persetujuan_tindakan WHERE id=? AND status='menunggu' FOR UPDATE",[$requestId])->getRowArray();
        if(!$request||(int)$request['pengguna_id']===$reviewerId){$db->transRollback();return false;}
        $db->table('ai_persetujuan_tindakan')->where('id',$requestId)->update(['status'=>$decision,'alasan'=>$reason,'diputuskan_oleh'=>$reviewerId,'diputuskan_pada'=>date('Y-m-d H:i:s')]);
        $db->table('audit_log')->insert(['pengguna_id'=>$reviewerId,'aksi'=>'ai_action_'.$decision,'entitas'=>'ai_persetujuan_tindakan','entitas_id'=>$requestId,'data_baru'=>json_encode(['alasan'=>$reason,'hash_payload'=>$request['hash_payload']]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();return false;}$db->transCommit();return true;
    }
}
