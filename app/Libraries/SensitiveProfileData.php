<?php
declare(strict_types=1);
namespace App\Libraries;

/** Encrypted per-user vault for optional sensitive fields; no plaintext is written to SQL or logs. */
final class SensitiveProfileData
{
    private const ALLOWED=['alamat_alternatif','catatan_pribadi','nomor_identitas'];
    public function save(int $userId,string $field,string $value): void
    {
        if($userId<1||!in_array($field,self::ALLOWED,true)||trim($value)==='')throw new \InvalidArgumentException('Field data pribadi tidak valid.');
        $cipher=SensitiveDataCipher::encrypt($value);$db=db_connect();$version=(string)(getenv('TOKO_DATA_ENCRYPTION_KEY_VERSION')?:'v1');
        $db->query('INSERT INTO data_pribadi_terenkripsi(pengguna_id,field_key,ciphertext,key_version,updated_at) VALUES(?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE ciphertext=VALUES(ciphertext),key_version=VALUES(key_version),updated_at=VALUES(updated_at)',[$userId,$field,$cipher,$version]);
    }
    public function read(int $userId,string $field): ?string
    {
        if($userId<1||!in_array($field,self::ALLOWED,true))throw new \InvalidArgumentException('Field data pribadi tidak valid.');
        $row=db_connect()->table('data_pribadi_terenkripsi')->where(['pengguna_id'=>$userId,'field_key'=>$field])->get()->getRowArray();
        return $row?SensitiveDataCipher::decrypt((string)$row['ciphertext']):null;
    }
    public function rotateAll(string $oldKey,string $newKey): int
    {
        $db=db_connect();$rows=$db->table('data_pribadi_terenkripsi')->get()->getResultArray();$rotated=0;$db->transBegin();
        try{foreach($rows as $row){$newCipher=SensitiveDataCipher::rotate((string)$row['ciphertext'],$oldKey,$newKey);$db->table('data_pribadi_terenkripsi')->where('id',$row['id'])->update(['ciphertext'=>$newCipher,'key_version'=>(string)(getenv('TOKO_NEW_DATA_ENCRYPTION_KEY_VERSION')?:'v2'),'updated_at'=>date('Y-m-d H:i:s')]);$rotated++;}
            if($db->transStatus()===false)throw new \RuntimeException('Transaksi rotasi kunci gagal.');$db->transCommit();return $rotated;
        }catch(\Throwable $e){$db->transRollback();throw $e;}
    }
}
