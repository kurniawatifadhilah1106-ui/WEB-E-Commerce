<?php
declare(strict_types=1);
namespace App\Libraries;

/** Idempotent importer for a trusted HTTPS product feed. */
final class ExternalProductImporter
{
    public function import(array $records,string $source='default'): array
    {
        if(!preg_match('/^[a-z0-9_-]{2,80}$/',$source))throw new \InvalidArgumentException('Kode sumber tidak valid.');
        $db=db_connect();$created=0;$updated=0;$skipped=0;$errors=[];
        foreach($records as $index=>$record){
            if(!is_array($record)||empty($record['id'])||empty($record['name'])||!isset($record['price'])||!is_numeric($record['price'])||(int)$record['price']<1){$skipped++;$errors[]='Baris '.($index+1).': data wajib tidak valid.';continue;}
            $externalId=substr((string)$record['id'],0,190);$name=mb_substr(trim((string)$record['name']),0,190);$price=(int)$record['price'];$stock=max(0,(int)($record['stock']??0));
            if($name===''){$skipped++;$errors[]='Baris '.($index+1).': nama kosong.';continue;}
            $hash=hash('sha256',json_encode($record,JSON_UNESCAPED_UNICODE|JSON_PARTIAL_OUTPUT_ON_ERROR)?:'{}');
            $db->transBegin();
            try{
                $link=$db->table('produk_sumber_eksternal')->where(['sumber'=>$source,'external_id'=>$externalId])->get()->getRowArray();
                if($link){
                    $productId=(int)$link['produk_id'];$db->table('produk')->where('id',$productId)->update(['nama_id'=>$name,'harga'=>$price,'stok'=>$stock,'deskripsi_id'=>substr((string)($record['description']??''),0,5000),'updated_at'=>date('Y-m-d H:i:s')]);
                    $db->table('produk_sumber_eksternal')->where('id',$link['id'])->update(['payload_hash'=>$hash,'diimpor_pada'=>date('Y-m-d H:i:s')]);$updated++;
                }else{
                    $baseSlug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',$name)??'produk','-'));$slug=($baseSlug!==''?$baseSlug:'produk').'-'.substr(hash('sha256',$source.'|'.$externalId),0,8);
                    $db->table('produk')->insert(['slug'=>$slug,'nama_id'=>$name,'deskripsi_id'=>substr((string)($record['description']??''),0,5000),'harga'=>$price,'stok'=>$stock,'aktif'=>1,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
                    $productId=(int)$db->insertID();$db->table('produk_sumber_eksternal')->insert(['sumber'=>$source,'external_id'=>$externalId,'produk_id'=>$productId,'payload_hash'=>$hash,'diimpor_pada'=>date('Y-m-d H:i:s')]);$created++;
                }
                if($db->transStatus()===false)throw new \RuntimeException('Transaksi impor gagal.');$db->transCommit();
            }catch(\Throwable $e){$db->transRollback();$skipped++;$errors[]='Baris '.($index+1).': '.substr($e->getMessage(),0,180);}
        }
        if($created+$updated>0)service('cache')->delete('store_home_products');
        return ['created'=>$created,'updated'=>$updated,'skipped'=>$skipped,'errors'=>$errors];
    }
}
