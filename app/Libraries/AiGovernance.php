<?php
declare(strict_types=1);
namespace App\Libraries;

/** Privacy and quota controls shared by any future AI provider adapter. */
final class AiGovernance
{
    public static function redact(string $text): string
    {
        $text = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[EMAIL]', $text) ?? $text;
        $text = preg_replace('/(?<!\d)(?:\+?62|0)8\d{7,12}(?!\d)/', '[NOMOR_TELEPON]', $text) ?? $text;
        $text = preg_replace('/(?<!\d)\d{16}(?!\d)/', '[NIK_ATAU_KARTU]', $text) ?? $text;
        return $text;
    }

    public function withinDailyQuota(int $userId, int $dailyLimit): bool
    {
        if ($userId < 1 || $dailyLimit < 1) return false;
        $count = db_connect()->table('ai_pemanggilan')->where('pengguna_id',$userId)
            ->where('created_at >=',date('Y-m-d 00:00:00'))->countAllResults();
        return $count < $dailyLimit;
    }

    /** Atomically reserves one daily AI call; safe against concurrent requests. */
    public function consumeDailyQuota(int $userId, int $dailyLimit): bool
    {
        if ($userId < 1 || $dailyLimit < 1) return false;
        $db = db_connect();
        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        $db->query(
            'INSERT INTO ai_kuota_harian (pengguna_id,tanggal,jumlah,batas,diperbarui_pada) VALUES (?,?,1,?,?) '
            . 'ON DUPLICATE KEY UPDATE jumlah=IF(jumlah < ?,jumlah+1,jumlah),batas=?,diperbarui_pada=?',
            [$userId, $today, $dailyLimit, $now, $dailyLimit, $dailyLimit, $now]
        );
        $row = $db->table('ai_kuota_harian')->select('jumlah,batas')->where(['pengguna_id'=>$userId,'tanggal'=>$today])->get()->getRowArray();
        return $row !== null && (int) $row['jumlah'] <= $dailyLimit;
    }

    public function record(int $userId, string $feature, string $input, ?string $output, string $status, int $inputTokens=0, int $outputTokens=0, float $cost=0): int
    {
        $allowed=['success','blocked','failed','pending_review'];
        if (!in_array($status,$allowed,true)) throw new \InvalidArgumentException('Status pemanggilan AI tidak valid.');
        if ($inputTokens<0||$outputTokens<0||$cost<0) throw new \InvalidArgumentException('Metrik AI tidak boleh negatif.');
        $db=db_connect();$db->table('ai_pemanggilan')->insert([
            'pengguna_id'=>$userId>0?$userId:null,'fitur'=>substr($feature,0,100),
            'input_hash'=>hash('sha256',self::redact($input)),
            'output_hash'=>$output===null?null:hash('sha256',self::redact($output)),
            'token_input'=>$inputTokens,'token_output'=>$outputTokens,'biaya'=>number_format($cost,4,'.',''),
            'status'=>$status,'created_at'=>date('Y-m-d H:i:s'),
        ]);
        return (int)$db->insertID();
    }

    public static function requiresHumanApproval(string $risk): bool
    {
        return in_array(strtolower(trim($risk)),['high','critical','keuangan','medis','hukum','hapus_data','ubah_hak_akses'],true);
    }
}
