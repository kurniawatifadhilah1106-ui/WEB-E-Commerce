<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class ProcessOrderDeadlines extends BaseCommand
{
    protected $group='Toko Online';
    protected $name='toko:proses-tenggat';
    protected $description='Melepas seluruh reservasi pesanan kedaluwarsa dan menyelesaikan pesanan yang sudah 7 hari dikirim.';
    public function run(array $params)
    {
        $db=db_connect();$now=date('Y-m-d H:i:s');$released=0;$completed=0;$deletedVideos=0;
        $db->query('CALL sp_lepas_reservasi_kedaluwarsa(@dibatalkan)');$released=(int)($db->query('SELECT @dibatalkan AS n')->getRowArray()['n']??0);$dueOrders=[]; // pelepasan reservasi kedaluwarsa dikerjakan prosedur basis data (juga dijadwalkan oleh event)
        foreach($dueOrders as $due){
            $orderId=(int)$due['pesanan_id'];$db->transBegin();$order=$db->query('SELECT * FROM pesanan WHERE id=? FOR UPDATE',[$orderId])->getRowArray();
            if(!$order){$db->transRollback();continue;}
            $reservations=$db->query('SELECT * FROM reservasi_stok WHERE pesanan_id=? AND status=\'aktif\' FOR UPDATE',[$orderId])->getResultArray();
            if($order['status']!=='menunggu_pembayaran'){$newStatus=$order['status']==='dibatalkan'?'dilepas':'terpakai';$db->table('reservasi_stok')->where('pesanan_id',$orderId)->where('status','aktif')->update(['status'=>$newStatus]);$db->transCommit();continue;}
            $lockedPeriod=$db->table('status_periode')->where(['tahun'=>(int)date('Y',strtotime($order['created_at'])),'bulan'=>(int)date('n',strtotime($order['created_at'])),'dikunci'=>1])->countAllResults();if($lockedPeriod){$db->transRollback();continue;}
            foreach($reservations as $r){$product=$db->query('SELECT * FROM produk WHERE id=? FOR UPDATE',[$r['produk_id']])->getRowArray();if($product){$before=(int)$product['stok'];$after=$before+(int)$r['jumlah'];$db->table('produk')->where('id',$product['id'])->update(['stok'=>$after]);$db->table('mutasi_stok')->insert(['produk_id'=>$product['id'],'jenis'=>'lepas_reservasi','jumlah'=>$r['jumlah'],'stok_sebelum'=>$before,'stok_sesudah'=>$after,'referensi'=>$order['nomor'],'catatan'=>'Reservasi kedaluwarsa otomatis','created_at'=>$now]);}$db->table('reservasi_stok')->where('id',$r['id'])->update(['status'=>'kedaluwarsa']);}
            $db->table('pesanan')->where('id',$orderId)->update(['status'=>'dibatalkan','updated_at'=>$now]);$db->table('riwayat_status_pesanan')->insert(['pesanan_id'=>$orderId,'dari_status'=>'menunggu_pembayaran','ke_status'=>'dibatalkan','alasan'=>'Batas pembayaran 24 jam berakhir otomatis','terjadi_pada'=>$now]);
            if($order['pengguna_id'])$db->table('notifikasi')->insert(['pengguna_id'=>$order['pengguna_id'],'judul'=>'Pesanan dibatalkan otomatis','isi'=>'Pesanan '.$order['nomor'].' dibatalkan karena batas pembayaran berakhir.','created_at'=>$now]);
            $db->table('audit_log')->insert(['aksi'=>'order_expired','entitas'=>'pesanan','entitas_id'=>$orderId,'data_baru'=>json_encode(['nomor'=>$order['nomor']]),'terjadi_pada'=>$now]);
            if($db->transStatus()===false){$db->transRollback();continue;}$db->transCommit();$released++;
        }
        $cutoff=date('Y-m-d H:i:s',time()-7*86400);$shipped=$db->table('pesanan')->where('status','dikirim')->where('tanggal_resi <=',$cutoff)->get()->getResultArray();
        foreach($shipped as $order){
            $lockedPeriod=$db->table('status_periode')->where(['tahun'=>(int)date('Y',strtotime($order['created_at'])),'bulan'=>(int)date('n',strtotime($order['created_at'])),'dikunci'=>1])->countAllResults();if($lockedPeriod)continue;
            $openReturn=$db->table('permintaan_retur')->where('pesanan_id',$order['id'])->whereNotIn('status',['ditolak','dibatalkan'])->countAllResults();if($openReturn>0)continue;
            $db->transBegin();$locked=$db->query('SELECT * FROM pesanan WHERE id=? FOR UPDATE',[$order['id']])->getRowArray();if(!$locked||$locked['status']!=='dikirim'){$db->transRollback();continue;}
            $db->table('pesanan')->where('id',$order['id'])->update(['status'=>'selesai','diterima_pada'=>$now,'updated_at'=>$now]);$db->table('pengiriman')->where('pesanan_id',$order['id'])->update(['status'=>'diterima','diterima_pada'=>$now,'updated_at'=>$now]);$db->table('riwayat_status_pesanan')->insert(['pesanan_id'=>$order['id'],'dari_status'=>'dikirim','ke_status'=>'selesai','alasan'=>'Selesai otomatis 7 hari setelah dikirim tanpa keluhan terbuka','terjadi_pada'=>$now]);if($order['pengguna_id'])$db->table('notifikasi')->insert(['pengguna_id'=>$order['pengguna_id'],'judul'=>'Pesanan selesai','isi'=>'Pesanan '.$order['nomor'].' ditandai selesai otomatis.','created_at'=>$now]);if($db->transStatus()===false){$db->transRollback();continue;}$db->transCommit();$completed++;
        }
        $expiredVideos=$db->table('video_unboxing')->where('hapus_setelah <=',$now)->get()->getResultArray();foreach($expiredVideos as $video){$path=WRITEPATH.'uploads/private/unboxing'.DIRECTORY_SEPARATOR.basename((string)$video['berkas']);if(is_file($path))@unlink($path);$db->table('video_unboxing')->where('id',$video['id'])->delete();$deletedVideos++;}
        CLI::write("Reservasi dilepas: {$released}; pesanan selesai otomatis: {$completed}; video unboxing dihapus: {$deletedVideos}",'green');
    }
}
