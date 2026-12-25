<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class ProcessRecurringOrders extends BaseCommand
{
    protected $group='Toko Online';
    protected $name='toko:proses-pesanan-berulang';
    protected $description='Membuat pesanan baru dari jadwal pesanan berulang yang sudah jatuh tempo.';
    public function run(array $params)
    {
        $db=db_connect();$now=date('Y-m-d H:i:s');$created=0;$skipped=0;
        $due=$db->table('pesanan_berulang')->where('aktif',1)->where('berikutnya <=',$now)->get()->getResultArray();
        foreach($due as $schedule){
            $detail=json_decode((string)$schedule['detail'],true);if(!is_array($detail)||empty($detail['items'])){$db->table('pesanan_berulang')->where('id',$schedule['id'])->update(['aktif'=>0]);$skipped++;continue;}
            $db->transBegin();$locked=$db->query('SELECT * FROM pesanan_berulang WHERE id=? FOR UPDATE',[$schedule['id']])->getRowArray();if(!$locked||!(int)$locked['aktif']||$locked['berikutnya']>$now){$db->transRollback();continue;}
            $periodLocked=$db->table('status_periode')->where(['tahun'=>(int)date('Y'),'bulan'=>(int)date('n'),'dikunci'=>1])->countAllResults();if($periodLocked){$db->transRollback();$skipped++;continue;}
            $user=$db->table('pengguna')->where(['id'=>$locked['pengguna_id'],'aktif'=>1])->get()->getRowArray();if(!$user){$db->table('pesanan_berulang')->where('id',$locked['id'])->update(['aktif'=>0]);$db->transCommit();$skipped++;continue;}
            $subtotal=0;$valid=true;$productRows=[];
            foreach($detail['items'] as $item){$product=$db->query('SELECT * FROM produk WHERE id=? AND aktif=1 AND deleted_at IS NULL FOR UPDATE',[$item['produk_id']])->getRowArray();if(!$product||(int)$product['stok']<(int)$item['jumlah']){$valid=false;break;}$currentPrice=(int)($product['harga_diskon']?:$product['harga']);$productRows[]=['item'=>$item,'product'=>$product,'price'=>$currentPrice];$subtotal+=$currentPrice*(int)$item['jumlah'];}
            if(!$valid){$next=date('Y-m-d H:i:s',time()+86400);$db->table('pesanan_berulang')->where('id',$locked['id'])->update(['berikutnya'=>$next,'updated_at'=>$now]);$db->table('notifikasi')->insert(['pengguna_id'=>$user['id'],'judul'=>'Pesanan berulang tertunda','isi'=>'Stok produk tidak mencukupi. Sistem akan mencoba kembali besok.','created_at'=>$now]);$db->transCommit();$skipped++;continue;}
            $number='ORD-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));$expires=date('Y-m-d H:i:s',time()+86400);
            $db->table('pesanan')->insert(['pengguna_id'=>$user['id'],'nomor'=>$number,'token'=>hash('sha256',random_bytes(32)),'nama'=>$detail['nama'],'no_wa'=>$detail['no_wa'],'alamat'=>$detail['alamat'],'provinsi'=>$detail['provinsi'],'kota'=>$detail['kota'],'kecamatan'=>$detail['kecamatan'],'kode_pos'=>$detail['kode_pos']??null,'kurir'=>$detail['kurir'],'catatan'=>'Pesanan berulang otomatis','subtotal'=>0,'diskon'=>0,'ongkir'=>0,'total'=>0,'status'=>'menunggu_pembayaran','batas_waktu'=>$expires,'created_at'=>$now,'updated_at'=>$now]);$orderId=(int)$db->insertID();
            foreach($productRows as $row){$item=$row['item'];$product=$row['product'];$qty=(int)$item['jumlah'];$price=(int)$row['price'];$before=(int)$product['stok'];$after=$before-$qty;$db->table('pesanan_item')->insert(['pesanan_id'=>$orderId,'produk_id'=>$product['id'],'nama_produk'=>$product['nama_id'],'harga_satuan'=>$price,'jumlah'=>$qty,'subtotal'=>$price*$qty,'created_at'=>$now]);try{$db->query('CALL sp_reservasi_produk(?,?,?, ?, @sp_ok, @sp_message)',[$orderId,$product['id'],$qty,$user['id']]);$result=$db->query('SELECT @sp_ok AS ok,@sp_message AS pesan')->getRowArray();if(!(int)($result['ok']??0))throw new \RuntimeException((string)($result['pesan']??'Reservasi stok gagal.'));}catch(\Throwable $e){$db->transRollback();log_message('error','Pesanan berulang gagal: '.$e->getMessage());$skipped++;continue 2;}}
            $db->table('riwayat_status_pesanan')->insert(['pesanan_id'=>$orderId,'dari_status'=>null,'ke_status'=>'menunggu_pembayaran','diubah_oleh'=>null,'alasan'=>'Dibuat otomatis dari jadwal berulang','terjadi_pada'=>$now]);
            $next=date('Y-m-d H:i:s',time()+(int)$locked['interval_hari']*86400);$db->table('pesanan_berulang')->where('id',$locked['id'])->update(['berikutnya'=>$next,'pesanan_terakhir_id'=>$orderId,'updated_at'=>$now]);$db->table('notifikasi')->insert(['pengguna_id'=>$user['id'],'judul'=>'Pesanan berulang dibuat','isi'=>'Pesanan '.$number.' dibuat otomatis. Selesaikan pembayaran dalam 24 jam.','created_at'=>$now]);
            if($db->transStatus()===false){$db->transRollback();$skipped++;continue;}$db->transCommit();$created++;
        }
        CLI::write("Pesanan berulang dibuat: {$created}; tertunda/dilewati: {$skipped}",'green');
    }
}
