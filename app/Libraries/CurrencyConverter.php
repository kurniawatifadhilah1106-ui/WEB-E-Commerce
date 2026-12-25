<?php
declare(strict_types=1);
namespace App\Libraries;
final class CurrencyConverter
{
    public function convert(float $amount,string $from,string $to,?string $at=null): float
    {
        $from=strtoupper($from);$to=strtoupper($to);$at??=date('Y-m-d H:i:s');
        if(!preg_match('/^[A-Z]{3}$/',$from)||!preg_match('/^[A-Z]{3}$/',$to)||$amount<0)throw new \InvalidArgumentException('Kode mata uang atau nominal tidak valid.');
        if($from===$to)return round($amount,2);
        $row=db_connect()->table('kurs_mata_uang')->where(['kode_asal'=>$from,'kode_tujuan'=>$to])->where('berlaku_mulai <=',$at)->groupStart()->where('berlaku_sampai',null)->orWhere('berlaku_sampai >',$at)->groupEnd()->orderBy('berlaku_mulai','DESC')->get()->getRowArray();
        if(!$row)throw new \RuntimeException('Kurs aktif tidak ditemukan untuk pasangan mata uang tersebut.');
        return round($amount*(float)$row['kurs'],2);
    }
}
