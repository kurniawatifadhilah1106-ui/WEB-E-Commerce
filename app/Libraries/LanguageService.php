<?php
declare(strict_types=1);
namespace App\Libraries;

final class LanguageService
{
    public const SUPPORTED=['id','en'];
    public function setForUser(int $userId,string $locale): void
    {
        if(!in_array($locale,self::SUPPORTED,true))throw new \InvalidArgumentException('Bahasa tidak didukung.');
        if($userId>0)db_connect()->table('preferensi_pengguna')->replace(['pengguna_id'=>$userId,'kunci'=>'locale','nilai'=>$locale]);
        session()->set('locale',$locale);
    }
    public function text(string $key,string $fallback,?string $locale=null): string
    {
        $locale??=(string)session('locale')?:'id';if(!in_array($locale,self::SUPPORTED,true))$locale='id';
        $row=db_connect()->table('terjemahan')->where(['kunci'=>$key,'locale'=>$locale])->get()->getRowArray();
        if($row)return (string)$row['teks'];
        if($locale!=='id'){$base=db_connect()->table('terjemahan')->where(['kunci'=>$key,'locale'=>'id'])->get()->getRowArray();if($base)return (string)$base['teks'];}
        return $fallback;
    }
}
