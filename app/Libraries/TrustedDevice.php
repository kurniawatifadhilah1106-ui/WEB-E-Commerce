<?php
declare(strict_types=1);
namespace App\Libraries;
final class TrustedDevice
{
    public static function deviceId(int $userId, ?string $token): ?int
    {
        if($userId<1||!is_string($token)||!preg_match('/^[a-f0-9]{64}$/',$token))return null;
        $row=db_connect()->table('perangkat_tepercaya')->select('id')->where(['pengguna_id'=>$userId,'token_hash'=>hash('sha256',$token)])->where('kedaluwarsa_pada >',date('Y-m-d H:i:s'))->get()->getRowArray();
        return $row?(int)$row['id']:null;
    }
    public static function isTrusted(int $userId, ?string $token): bool
    {
        if($userId<1||!is_string($token)||!preg_match('/^[a-f0-9]{64}$/',$token))return false;
        $db=db_connect();$row=$db->table('perangkat_tepercaya')->where(['pengguna_id'=>$userId,'token_hash'=>hash('sha256',$token)])->where('kedaluwarsa_pada >',date('Y-m-d H:i:s'))->get()->getRowArray();
        if(!$row)return false;
        $db->table('perangkat_tepercaya')->where('id',$row['id'])->update(['terakhir_dipakai'=>date('Y-m-d H:i:s')]);
        return true;
    }
}
