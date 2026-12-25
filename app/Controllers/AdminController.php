<?php
declare(strict_types=1);
namespace App\Controllers;
use CodeIgniter\HTTP\RedirectResponse;
class AdminController extends BaseController
{
    public function index()
    {
        $db=db_connect();
        $byStatus=[];foreach($db->query('SELECT status,jumlah,nilai FROM vw_dashboard_pesanan')->getResultArray() as $r)$byStatus[$r['status']]=['jumlah'=>(int)$r['jumlah'],'nilai'=>(int)$r['nilai']];
        $lowStock=$db->query('SELECT id,nama_id,stok FROM vw_dashboard_stok_menipis ORDER BY stok,nama_id LIMIT 20')->getResultArray();
        return view('admin/dashboard',['title'=>'Dashboard Toko Online','byStatus'=>$byStatus,'lowStock'=>$lowStock,'stats'=>[
            'produk'=>$db->table('produk')->where('deleted_at',null)->countAllResults(),
            'pesanan'=>array_sum(array_column($byStatus,'jumlah')),
            'member'=>$db->table('pengguna')->where('peran','member')->countAllResults(),
            'menunggu'=>$byStatus['menunggu_pembayaran']['jumlah']??0,
        ]]);
    }
    public function products()
    {
        $db=db_connect();$q=trim((string)$this->request->getGet('q'));$page=max(1,(int)$this->request->getGet('page'));$perPage=15;
        $builder=$db->table('produk')->where('deleted_at',null);if($q!=='')$builder->groupStart()->like('nama_id',$q)->orLike('slug',$q)->groupEnd();
        $total=(clone $builder)->countAllResults();$pages=max(1,(int)ceil($total/$perPage));
        return view('admin/products',['title'=>'Kelola Produk','q'=>$q,'page'=>$page,'pages'=>$pages,'total'=>$total,'products'=>$builder->orderBy('created_at','DESC')->get($perPage,($page-1)*$perPage)->getResultArray(),'archived'=>$db->table('produk')->where('deleted_at !=',null)->orderBy('deleted_at','DESC')->get()->getResultArray(),'categories'=>$db->table('kategori_produk')->where('deleted_at',null)->where('aktif',1)->orderBy('nama')->get()->getResultArray(),'units'=>$db->table('referensi_satuan')->where('aktif',1)->orderBy('nama')->get()->getResultArray()]);
    }
    public function editProduct(int $id)
    {
        $db=db_connect();$product=$db->table('produk')->where('id',$id)->where('deleted_at',null)->get()->getRowArray();if(!$product)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        return view('admin/products',['title'=>'Ubah Produk','products'=>$db->table('produk')->where('deleted_at',null)->orderBy('created_at','DESC')->get()->getResultArray(),'archived'=>$db->table('produk')->where('deleted_at !=',null)->orderBy('deleted_at','DESC')->get()->getResultArray(),'categories'=>$db->table('kategori_produk')->where('deleted_at',null)->where('aktif',1)->orderBy('nama')->get()->getResultArray(),'units'=>$db->table('referensi_satuan')->where('aktif',1)->orderBy('nama')->get()->getResultArray(),'product'=>$product]);
    }
    public function saveProduct(): RedirectResponse
    {
        $id=(int)$this->request->getPost('id');
        $rules=['nama_id'=>'required|min_length[2]|max_length[190]','harga'=>'required|is_natural_no_zero','stok'=>'required|is_natural'];
        if(!$this->validate($rules))return redirect()->back()->withInput()->with('errors',$this->validator->getErrors());
        $name=trim((string)$this->request->getPost('nama_id'));$price=(int)$this->request->getPost('harga');$discount=$this->request->getPost('harga_diskon')!==''?(int)$this->request->getPost('harga_diskon'):null;
        if($discount!==null&&($discount<0||$discount>$price))return redirect()->back()->withInput()->with('error','Harga diskon tidak boleh melebihi harga normal.');
        $db=db_connect();$categoryId=(int)$this->request->getPost('kategori_id');$unitCode=trim((string)$this->request->getPost('satuan_id'));if($categoryId&&!$db->table('kategori_produk')->where(['id'=>$categoryId,'aktif'=>1])->where('deleted_at',null)->countAllResults())return redirect()->back()->withInput()->with('error','Kategori tidak tersedia.');if($unitCode!==''&&!$db->table('referensi_satuan')->where(['kode'=>$unitCode,'aktif'=>1])->countAllResults())return redirect()->back()->withInput()->with('error','Satuan tidak tersedia.');$slug=url_title($name,'-',true);$exists=$db->table('produk')->where('slug',$slug)->where('id !=',$id)->countAllResults();if($exists)$slug.='-'.strtolower(bin2hex(random_bytes(3)));
        $data=['nama_id'=>$name,'slug'=>$slug,'kategori_id'=>$categoryId?:null,'satuan_id'=>$unitCode?:null,'deskripsi_id'=>$this->request->getPost('deskripsi_id'),'harga'=>$price,'harga_diskon'=>$discount,'stok'=>(int)$this->request->getPost('stok'),'aktif'=>$this->request->getPost('aktif')?1:0,'updated_at'=>date('Y-m-d H:i:s')];
        $isNew = $id === 0;
        $oldSlug = null;
        $db->transBegin();
        if($id){
            $old=$db->query('SELECT * FROM produk WHERE id=? FOR UPDATE',[$id])->getRowArray();
            if(!$old){$db->transRollback();return redirect()->back()->with('error','Produk tidak ditemukan.');}
            $oldSlug = (string) $old['slug'];
            $db->table('produk_versi')->insert(['produk_id'=>$id,'data_lama'=>json_encode($old,JSON_UNESCAPED_UNICODE),'alasan'=>'Perubahan melalui panel admin','diubah_oleh'=>session('user_id'),'created_at'=>date('Y-m-d H:i:s')]);
            $db->table('produk')->where('id',$id)->update($data);
            $delta=$data['stok']-(int)$old['stok'];
            if($delta!==0)$db->table('mutasi_stok')->insert(['produk_id'=>$id,'jenis'=>'penyesuaian','jumlah'=>$delta,'stok_sebelum'=>$old['stok'],'stok_sesudah'=>$data['stok'],'catatan'=>'Penyesuaian melalui admin','dibuat_oleh'=>session('user_id')]);
        }else{
            $data['created_at']=date('Y-m-d H:i:s');$db->table('produk')->insert($data);$id=(int)$db->insertID();
            if($data['stok']>0)$db->table('mutasi_stok')->insert(['produk_id'=>$id,'jenis'=>'masuk','jumlah'=>$data['stok'],'stok_sebelum'=>0,'stok_sesudah'=>$data['stok'],'catatan'=>'Stok awal produk','dibuat_oleh'=>session('user_id')]);
        }
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>$isNew?'product_created':'product_saved','entitas'=>'produk','entitas_id'=>$id,'data_lama'=>$isNew?null:json_encode($old,JSON_UNESCAPED_UNICODE),'data_baru'=>json_encode($data),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Produk gagal disimpan.');}$db->transCommit();
        service('cache')->delete('store_home_products');
        if($oldSlug!==null)service('cache')->delete('store_product_'.sha1($oldSlug));
        service('cache')->delete('store_product_'.sha1($slug));
        return redirect()->to('/admin/produk')->with('success','Produk tersimpan.');
    }
    public function deleteProduct(int $id): RedirectResponse
    {
        $db=db_connect();$row=$db->table('produk')->where('id',$id)->where('deleted_at',null)->get()->getRowArray();if(!$row)return redirect()->back()->with('error','Produk tidak ditemukan.');
        $db->table('produk')->where('id',$id)->update(['deleted_at'=>date('Y-m-d H:i:s'),'aktif'=>0,'updated_at'=>date('Y-m-d H:i:s')]);
        service('cache')->delete('store_home_products');service('cache')->delete('store_product_'.sha1((string)$row['slug']));
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'product_archived','entitas'=>'produk','entitas_id'=>$id,'data_lama'=>json_encode($row),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/produk')->with('success','Produk diarsipkan (soft delete).');
    }
    public function restoreProduct(int $id): RedirectResponse
    {
        $db=db_connect();$row=$db->table('produk')->where('id',$id)->where('deleted_at !=',null)->get()->getRowArray();if(!$row)return redirect()->back()->with('error','Produk arsip tidak ditemukan.');
        $db->table('produk')->where('id',$id)->update(['deleted_at'=>null,'aktif'=>1,'updated_at'=>date('Y-m-d H:i:s')]);
        service('cache')->delete('store_home_products');service('cache')->delete('store_product_'.sha1((string)$row['slug']));
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'product_restored','entitas'=>'produk','entitas_id'=>$id,'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/produk')->with('success','Produk berhasil dipulihkan.');
    }
    public function updateOrderStatus(int $id): RedirectResponse
    {
        $allowed=['menunggu_pembayaran'=>['dibatalkan'],'dibayar'=>['diproses'],'diproses'=>['dikirim'],'dikirim'=>['selesai'],'selesai'=>[],'dibatalkan'=>[]];$db=db_connect();$db->transBegin();
        $order=$db->query('SELECT * FROM pesanan WHERE id=? FOR UPDATE',[$id])->getRowArray();$next=(string)$this->request->getPost('status');
        if($order){$period=$db->table('status_periode')->where(['tahun'=>(int)date('Y',strtotime($order['created_at'])),'bulan'=>(int)date('n',strtotime($order['created_at'])),'dikunci'=>1])->countAllResults();if($period){$db->transRollback();return redirect()->back()->with('error','Periode pesanan telah dikunci.');}}
        if(!$order||!in_array($next,$allowed[$order['status']]??[],true)){$db->transRollback();return redirect()->back()->with('error','Perpindahan status tidak diizinkan.');}
        $shipmentData=['status'=>$next,'updated_at'=>date('Y-m-d H:i:s')];
        if($next==='dikirim'){$resi=trim((string)$this->request->getPost('resi'));if($resi===''){$db->transRollback();return redirect()->back()->with('error','Nomor resi wajib diisi saat pesanan dikirim.');}$shipmentData['resi']=$resi;$shipmentData['tanggal_resi']=date('Y-m-d H:i:s');$db->table('pengiriman')->replace(['pesanan_id'=>$id,'kurir'=>$order['kurir'],'no_resi'=>$resi,'status'=>'dikirim','dikirim_pada'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);}
        if($next==='selesai')$shipmentData['diterima_pada']=date('Y-m-d H:i:s');
        $db->table('pesanan')->where('id',$id)->update($shipmentData);
        $db->table('riwayat_status_pesanan')->insert(['pesanan_id'=>$id,'dari_status'=>$order['status'],'ke_status'=>$next,'diubah_oleh'=>session('user_id'),'alasan'=>$this->request->getPost('alasan')]);
        if($next==='dibatalkan'){$db->query('CALL sp_lepas_reservasi_pesanan(?,?,@released_count)',[$id,session('user_id')]);$db->query('SELECT @released_count AS released_count')->getRowArray();}
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Gagal memperbarui status.');}$db->transCommit();
        try{$ownerRow=$db->table('pengguna')->select('email')->where('id',$order['pengguna_id'])->get()->getRowArray();
            \App\Libraries\WebhookPublisher::publish((int)$order['pengguna_id'],'pesanan.status',['nomor'=>$order['nomor'],'status'=>$next]);
            $wants=\App\Libraries\Notifier::enabled((int)$order['pengguna_id'],'pesanan');
            if($wants)\App\Libraries\Notifier::send((int)$order['pengguna_id'],'pesanan','Pesanan '.$order['nomor'].' kini berstatus '.str_replace('_',' ',$next),'Status pesanan berubah menjadi '.str_replace('_',' ',$next).'.');
            if($wants&&$ownerRow&&filter_var($ownerRow['email'],FILTER_VALIDATE_EMAIL))\App\Libraries\Mailer::queue('pesanan-status-'.$id.'-'.$next,$ownerRow['email'],'Pesanan '.$order['nomor'].' kini berstatus '.str_replace('_',' ',$next),'<p>Status pesanan <strong>'.esc($order['nomor']).'</strong> berubah menjadi <strong>'.esc(str_replace('_',' ',$next)).'</strong>.</p>');
        }catch(\Throwable $e){log_message('error','Pemberitahuan status pesanan gagal: '.$e->getMessage());}
        return redirect()->back()->with('success','Status pesanan diperbarui.');
    }
    public function orders()
    {
        $orders=db_connect()->table('pesanan')->orderBy('created_at','DESC')->limit(200)->get()->getResultArray();return view('admin/orders',['title'=>'Kelola Pesanan','orders'=>$orders]);
    }
    public function verifyPayment(int $orderId): RedirectResponse
    {
        $db=db_connect();$decision=(string)$this->request->getPost('keputusan');$reason=trim((string)$this->request->getPost('catatan'));
        if(!in_array($decision,['terima','tolak'],true)||mb_strlen($reason)<5)return redirect()->back()->with('error','Keputusan pembayaran tidak valid atau alasan kurang dari 5 karakter.');
        $db->transBegin();$order=$db->query('SELECT * FROM pesanan WHERE id=? FOR UPDATE',[$orderId])->getRowArray();
        $payment=$db->query('SELECT * FROM pembayaran WHERE pesanan_id=? AND status=\'menunggu\' ORDER BY id DESC LIMIT 1 FOR UPDATE',[$orderId])->getRowArray();
        if(!$order||!$payment||$order['status']!=='menunggu_pembayaran'||strtotime((string)$order['batas_waktu'])<time()){$db->transRollback();return redirect()->back()->with('error','Pembayaran tidak ditemukan atau sudah diproses.');}
        $periodLocked=$db->table('status_periode')->where(['tahun'=>(int)date('Y',strtotime($order['created_at'])),'bulan'=>(int)date('n',strtotime($order['created_at'])),'dikunci'=>1])->countAllResults();if($periodLocked){$db->transRollback();return redirect()->back()->with('error','Periode pesanan telah dikunci.');}
        $now=date('Y-m-d H:i:s');$newStatus=$decision==='terima'?'dibayar':'ditolak';
        try{$okDecision=$db->table('keputusan_dokumen')->insert(['jenis'=>'pembayaran','dokumen_id'=>$orderId,'tingkat'=>1,'keputusan'=>$decision==='terima'?'setuju':'tolak','alasan'=>$reason,'pelaku_id'=>session('user_id'),'created_at'=>$now]);}catch(\Throwable $e){$okDecision=false;}
        if(!$okDecision){$db->transRollback();return redirect()->back()->with('error','Keputusan ditolak: Anda tidak boleh memverifikasi pembayaran pesanan sendiri (pemisahan tugas).');}
        $db->table('pembayaran')->where('id',$payment['id'])->update(['status'=>$newStatus,'diverifikasi_oleh'=>session('user_id'),'catatan'=>$reason,'updated_at'=>$now]);
        if($decision==='terima'){$db->table('pesanan')->where('id',$orderId)->update(['status'=>'dibayar','updated_at'=>$now]);$db->table('reservasi_stok')->where('pesanan_id',$orderId)->where('status','aktif')->update(['status'=>'terpakai']);$db->table('riwayat_status_pesanan')->insert(['pesanan_id'=>$orderId,'dari_status'=>'menunggu_pembayaran','ke_status'=>'dibayar','diubah_oleh'=>session('user_id'),'alasan'=>$reason?:'Pembayaran diverifikasi','terjadi_pada'=>$now]);}
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>$decision==='terima'?'payment_approved':'payment_rejected','entitas'=>'pesanan','entitas_id'=>$orderId,'data_baru'=>json_encode(['payment_id'=>$payment['id'],'catatan'=>$reason]),'terjadi_pada'=>$now]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Verifikasi pembayaran gagal.');}$db->transCommit();
        try{if(!empty($order['pengguna_id']))\App\Libraries\Notifier::send((int)$order['pengguna_id'],'pesanan',$decision==='terima'?'Pembayaran pesanan diterima':'Pembayaran pesanan ditolak','Pembayaran untuk pesanan '.($order['nomor']??'').($decision==='terima'?' telah diverifikasi.':' tidak dapat diverifikasi: '.$reason));}catch(\Throwable $e){log_message('error','Notifikasi pembayaran gagal: '.$e->getMessage());}return redirect()->to('/admin/pesanan')->with('success','Pembayaran berhasil diproses.');
    }
    public function returnRequests()
    {
        $rows=db_connect()->table('permintaan_retur r')->select('r.*,p.nomor,p.nama,p.total,p.pengguna_id')->join('pesanan p','p.id=r.pesanan_id')->orderBy('r.created_at','DESC')->limit(200)->get()->getResultArray();return view('admin/returns',['title'=>'Permintaan Retur dan Refund','returns'=>$rows]);
    }
    public const RETURN_TWO_LEVEL_FROM = 500000;

    public function reviewReturn(int $id): RedirectResponse
    {
        $db=db_connect();$decision=(string)$this->request->getPost('keputusan');$reason=trim((string)$this->request->getPost('alasan_keputusan'));$amountInput=(int)$this->request->getPost('nominal_refund');
        if(!in_array($decision,['setujui','tolak'],true)||mb_strlen($reason)<5)return redirect()->back()->with('error','Keputusan atau alasan tidak valid.');
        $db->transBegin();$retur=$db->query('SELECT r.*,p.total,p.nomor FROM permintaan_retur r JOIN pesanan p ON p.id=r.pesanan_id WHERE r.id=? FOR UPDATE',[$id])->getRowArray();
        if(!$retur||$retur['status']!=='diajukan'){$db->transRollback();return redirect()->back()->with('error','Permintaan retur tidak ditemukan atau sudah diproses.');}
        $periodLocked=$db->table('status_periode')->where(['tahun'=>(int)date('Y',strtotime($retur['created_at'])),'bulan'=>(int)date('n',strtotime($retur['created_at'])),'dikunci'=>1])->countAllResults();if($periodLocked){$db->transRollback();return redirect()->back()->with('error','Periode transaksi telah dikunci.');}
        $lines=$db->query('SELECT ri.*,pi.produk_id,pi.nama_produk FROM retur_item ri JOIN pesanan_item pi ON pi.id=ri.pesanan_item_id WHERE ri.retur_id=?',[$id])->getResultArray();
        $proposed=(int)array_sum(array_column($lines,'nominal'));$required=$proposed>=self::RETURN_TWO_LEVEL_FROM?2:1;
        $level=(int)$db->table('keputusan_dokumen')->where(['jenis'=>'retur','dokumen_id'=>$id])->countAllResults()+1;
        try{$ok=$db->table('keputusan_dokumen')->insert(['jenis'=>'retur','dokumen_id'=>$id,'tingkat'=>$level,'keputusan'=>$decision==='setujui'?'setuju':'tolak','alasan'=>$reason,'pelaku_id'=>session('user_id'),'created_at'=>date('Y-m-d H:i:s')]);}catch(\Throwable $e){$ok=false;}
        if(!$ok){$db->transRollback();return redirect()->back()->with('error','Keputusan ditolak: Anda tidak boleh memutuskan retur pesanan sendiri, dan satu orang tidak boleh memberi dua persetujuan pada dokumen yang sama.');}
        $now=date('Y-m-d H:i:s');
        if($decision==='tolak'){
            $db->table('permintaan_retur')->where('id',$id)->update(['status'=>'ditolak','alasan_keputusan'=>$reason,'nominal_refund'=>null,'updated_at'=>$now]);
            $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'return_rejected','entitas'=>'permintaan_retur','entitas_id'=>$id,'data_baru'=>json_encode(['tingkat'=>$level,'alasan'=>$reason]),'terjadi_pada'=>$now]);
        }elseif($level<$required){
            $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'return_approval_step','entitas'=>'permintaan_retur','entitas_id'=>$id,'data_baru'=>json_encode(['tingkat'=>$level,'dibutuhkan'=>$required,'alasan'=>$reason]),'terjadi_pada'=>$now]);
            if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Keputusan gagal disimpan.');}$db->transCommit();
            return redirect()->to('/admin/retur')->with('success','Persetujuan tingkat '.$level.' dari '.$required.' tercatat; menunggu persetujuan berikutnya.');
        }else{
            $amount=$amountInput>0?$amountInput:$proposed;$already=(int)($db->table('refund_ledger')->selectSum('nominal','total')->where('pesanan_id',$retur['pesanan_id'])->get()->getRowArray()['total']??0);
            if($amount<1||$amount>$proposed||$amount>(int)$retur['total']-$already){$db->transRollback();return redirect()->back()->with('error','Nominal refund melebihi nilai barang yang diretur atau sisa nilai transaksi.');}
            $db->table('refund_ledger')->insert(['retur_id'=>$id,'pesanan_id'=>$retur['pesanan_id'],'nominal'=>$amount,'alasan'=>$reason,'disetujui_oleh'=>session('user_id'),'status'=>'disetujui','created_at'=>$now]);
            foreach($lines as $line){
                $pr=$db->query('SELECT stok FROM produk WHERE id=? FOR UPDATE',[$line['produk_id']])->getRowArray();if(!$pr)continue;$before=(int)$pr['stok'];$after=$before+(int)$line['jumlah'];
                $db->table('produk')->where('id',$line['produk_id'])->update(['stok'=>$after,'updated_at'=>$now]);
                $db->table('mutasi_stok')->insert(['produk_id'=>$line['produk_id'],'jenis'=>'retur','jumlah'=>(int)$line['jumlah'],'stok_sebelum'=>$before,'stok_sesudah'=>$after,'referensi'=>$retur['nomor'],'catatan'=>'Retur barang disetujui','dibuat_oleh'=>session('user_id'),'created_at'=>$now]);
            }
            $db->table('permintaan_retur')->where('id',$id)->update(['status'=>'disetujui','alasan_keputusan'=>$reason,'nominal_refund'=>$amount,'updated_at'=>$now]);
            $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'refund_approved','entitas'=>'permintaan_retur','entitas_id'=>$id,'data_baru'=>json_encode(['nominal'=>$amount,'tingkat'=>$level,'alasan'=>$reason]),'terjadi_pada'=>$now]);
        }
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Keputusan refund gagal disimpan.');}$db->transCommit();return redirect()->to('/admin/retur')->with('success','Permintaan retur diproses.');
    }
    public function uploadRefundProof(int $ledgerId): RedirectResponse
    {
        $db=db_connect();$ledger=$db->table('refund_ledger')->where(['id'=>$ledgerId,'status'=>'disetujui'])->get()->getRowArray();if(!$ledger)return redirect()->back()->with('error','Refund tidak ditemukan atau sudah dibayar.');
        $file=$this->request->getFile('bukti_transfer');if(\App\Libraries\UploadGuard::problem($file,['image/jpeg','image/png','application/pdf'],['jpg','jpeg','png','pdf'],5*1024*1024)!==null)return redirect()->back()->with('error','Bukti transfer harus JPG, PNG, atau PDF maksimal 5 MB.');
        $name=bin2hex(random_bytes(20)).'.'.strtolower($file->getExtension());$dir=WRITEPATH.'uploads/private/refunds';if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))return redirect()->back()->with('error','Folder bukti refund tidak tersedia.');if(!$file->move($dir,$name))return redirect()->back()->with('error','Bukti transfer gagal diunggah.');
        $db->table('refund_ledger')->where('id',$ledgerId)->update(['status'=>'dibayar','bukti_transfer'=>$name]);$db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'refund_paid','entitas'=>'refund_ledger','entitas_id'=>$ledgerId,'terjadi_pada'=>date('Y-m-d H:i:s')]);return redirect()->to('/admin/retur')->with('success','Bukti transfer refund disimpan.');
    }
    public function closePeriod(): RedirectResponse
    {
        $year=(int)$this->request->getPost('tahun');$month=(int)$this->request->getPost('bulan');if($year<2020||$year>2100||$month<1||$month>12)return redirect()->back()->with('error','Periode tidak valid.');
        $db=db_connect();$db->query('CALL sp_tutup_periode(?,?,?,@period_ok,@period_message)',[$year,$month,session('user_id')]);$result=$db->query('SELECT @period_ok AS ok,@period_message AS pesan')->getRowArray();if(!(int)($result['ok']??0))return redirect()->back()->with('error',$result['pesan']??'Periode gagal dikunci.');
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'period_closed','entitas'=>'status_periode','data_baru'=>json_encode(['tahun'=>$year,'bulan'=>$month]),'terjadi_pada'=>date('Y-m-d H:i:s')]);return redirect()->to('/admin/pesanan')->with('success','Periode berhasil dikunci.');
    }
    public function reopenPeriod(): RedirectResponse
    {
        $year=(int)$this->request->getPost('tahun');$month=(int)$this->request->getPost('bulan');$reason=trim((string)$this->request->getPost('alasan'));
        if($year<2020||$year>2100||$month<1||$month>12)return redirect()->back()->with('error','Periode tidak valid.');
        $db=db_connect();$db->query('CALL sp_buka_periode(?,?,?,?,@period_ok,@period_message)',[$year,$month,session('user_id'),$reason]);
        $result=$db->query('SELECT @period_ok AS ok,@period_message AS pesan')->getRowArray();
        if(!(int)($result['ok']??0))return redirect()->back()->with('error',$result['pesan']??'Periode gagal dibuka.');
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'period_reopened','entitas'=>'status_periode','data_baru'=>json_encode(['tahun'=>$year,'bulan'=>$month,'alasan'=>$reason]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/pesanan')->with('success','Periode dibuka kembali dan alasannya tercatat.');
    }
    public function exportUsers()
    {
        $users=db_connect()->table('pengguna')->select('id,nama,email,no_wa,peran,aktif,created_at')->where('deleted_at',null)->orderBy('id')->get()->getResultArray();
        $canSeePii=(new \App\Libraries\Authorization())->hasPermission((int)session('user_id'),'member.pii.view');
        $fp=fopen('php://temp','r+');fputcsv($fp,['id','nama','email','no_wa','peran','aktif','dibuat']);
        foreach($users as $u){fputcsv($fp,[$u['id'],$u['nama'],$canSeePii?$u['email']:\App\Libraries\DataMasker::email((string)$u['email']),$canSeePii?(string)$u['no_wa']:\App\Libraries\DataMasker::phone((string)($u['no_wa']??'')),$u['peran'],$u['aktif'],$u['created_at']]);}
        rewind($fp);$csv=stream_get_contents($fp);fclose($fp);
        db_connect()->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>$canSeePii?'users_exported_pii':'users_exported_masked','entitas'=>'ekspor','data_baru'=>json_encode(['jumlah'=>count($users)]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return $this->response->setHeader('Content-Type','text/csv; charset=UTF-8')->setHeader('Content-Disposition','attachment; filename="pengguna.csv"')->setBody("\xEF\xBB\xBF".$csv);
    }
    public function setSupervisor(int $id): RedirectResponse
    {
        $boss=(int)$this->request->getPost('atasan_id');$db=db_connect();
        if($id===$boss)return redirect()->back()->with('error','Seseorang tidak dapat menjadi atasan dirinya sendiri.');
        if($boss>0){$cursor=$boss;$seen=[];while($cursor&&!isset($seen[$cursor])){if($cursor===$id)return redirect()->back()->with('error','Rantai atasan tidak boleh membentuk lingkaran.');$seen[$cursor]=true;$cursor=(int)($db->table('pengguna')->select('atasan_id')->where('id',$cursor)->get()->getRowArray()['atasan_id']??0);}if(!$db->table('pengguna')->where('id',$boss)->countAllResults())return redirect()->back()->with('error','Atasan tidak ditemukan.');}
        $db->table('pengguna')->where('id',$id)->update(['atasan_id'=>$boss>0?$boss:null,'updated_at'=>date('Y-m-d H:i:s')]);
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'supervisor_set','entitas'=>'pengguna','entitas_id'=>$id,'data_baru'=>json_encode(['atasan_id'=>$boss]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        return redirect()->to('/admin/pengguna')->with('success','Atasan diperbarui.');
    }
    public function productVersions(int $id)
    {
        $db=db_connect();$product=$db->table('produk')->where('id',$id)->get()->getRowArray();if(!$product)return redirect()->to('/admin/produk')->with('error','Produk tidak ditemukan.');
        $versions=$db->table('produk_versi v')->select('v.*,u.nama AS pengubah')->join('pengguna u','u.id=v.diubah_oleh','left')->where('v.produk_id',$id)->orderBy('v.id','DESC')->get()->getResultArray();
        return view('admin/product_versions',['title'=>'Riwayat Versi Produk','product'=>$product,'versions'=>$versions]);
    }
    public function restoreProductVersion(int $id,int $versionId): RedirectResponse
    {
        $db=db_connect();$v=$db->table('produk_versi')->where(['id'=>$versionId,'produk_id'=>$id])->get()->getRowArray();if(!$v)return redirect()->back()->with('error','Versi tidak ditemukan.');
        $old=json_decode((string)$v['data_lama'],true);if(!is_array($old))return redirect()->back()->with('error','Data versi rusak.');
        $db->transBegin();$current=$db->query('SELECT * FROM produk WHERE id=? FOR UPDATE',[$id])->getRowArray();if(!$current){$db->transRollback();return redirect()->back()->with('error','Produk tidak ditemukan.');}
        $db->table('produk_versi')->insert(['produk_id'=>$id,'data_lama'=>json_encode($current,JSON_UNESCAPED_UNICODE),'alasan'=>'Sebelum memulihkan versi #'.$versionId,'diubah_oleh'=>session('user_id'),'created_at'=>date('Y-m-d H:i:s')]);
        $restore=[];foreach(['nama_id','nama_en','harga','harga_diskon','deskripsi_id','deskripsi_en','kategori_id','aktif','bpom'] as $f)if(array_key_exists($f,$old))$restore[$f]=$old[$f];$restore['updated_at']=date('Y-m-d H:i:s');
        $db->table('produk')->where('id',$id)->update($restore);
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'product_version_restored','entitas'=>'produk','entitas_id'=>$id,'data_baru'=>json_encode(['versi'=>$versionId]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Pemulihan versi gagal.');}$db->transCommit();
        return redirect()->to('/admin/produk/'.$id.'/versi')->with('success','Versi #'.$versionId.' dipulihkan menjadi data aktif.');
    }
    public function overdueOrders()
    {
        $rows=db_connect()->query('SELECT v.*,d.nominal AS denda FROM vw_pesanan_terlambat v LEFT JOIN denda_pesanan d ON d.pesanan_id=v.id ORDER BY v.jam_terlambat DESC LIMIT 200')->getResultArray();
        return view('admin/overdue',['title'=>'Pesanan Terlambat Dibayar','rows'=>$rows]);
    }
    public function vouchers()
    {
        return view('admin/vouchers',['title'=>'Voucher dan Promosi','vouchers'=>db_connect()->table('voucher')->orderBy('id','DESC')->limit(100)->get()->getResultArray()]);
    }
    public function saveVoucher(): RedirectResponse
    {
        $code=strtoupper(trim((string)$this->request->getPost('kode')));$type=(string)$this->request->getPost('jenis');$value=(int)$this->request->getPost('nilai');
        $max=$this->request->getPost('maks_diskon');$quota=$this->request->getPost('kuota_total');$min=(int)$this->request->getPost('minimal_belanja');$perUser=max(1,(int)$this->request->getPost('batas_per_pengguna'));
        $start=trim((string)$this->request->getPost('mulai_pada'));$end=trim((string)$this->request->getPost('berakhir_pada'));
        if(!preg_match('/^[A-Z0-9_-]{3,40}$/',$code)||!in_array($type,['persen','nominal'],true)||$value<1||($type==='persen'&&$value>100))return redirect()->back()->with('error','Kode (3-40 huruf/angka), jenis, dan nilai voucher tidak valid (persen maksimal 100).');
        $startAt=$start!==''?date('Y-m-d H:i:s',strtotime($start)):null;$endAt=$end!==''?date('Y-m-d H:i:s',strtotime($end)):null;
        if($startAt&&$endAt&&$startAt>=$endAt)return redirect()->back()->with('error','Tanggal berakhir harus setelah tanggal mulai.');
        $db=db_connect();$now=date('Y-m-d H:i:s');
        $row=['kode'=>$code,'judul'=>mb_substr(trim((string)$this->request->getPost('judul'))?:$code,0,150),'jenis'=>$type,'nilai'=>$value,'maks_diskon'=>$max!==null&&$max!==''?(int)$max:null,'minimal_belanja'=>$min,'kuota_total'=>$quota!==null&&$quota!==''?(int)$quota:null,'batas_per_pengguna'=>$perUser,'mulai_pada'=>$startAt,'berakhir_pada'=>$endAt,'aktif'=>$this->request->getPost('aktif')?1:0,'updated_at'=>$now];
        $existing=$db->table('voucher')->where('kode',$code)->get()->getRowArray();
        if($existing)$db->table('voucher')->where('id',$existing['id'])->update($row);else $db->table('voucher')->insert($row+['created_at'=>$now]);
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>$existing?'voucher_updated':'voucher_created','entitas'=>'voucher','data_baru'=>json_encode($row),'terjadi_pada'=>$now]);
        return redirect()->to('/admin/voucher')->with('success','Voucher '.$code.' disimpan.');
    }
    public function orderDetail(int $id)
    {
        $db=db_connect();$order=$db->table('pesanan')->where('id',$id)->get()->getRowArray();if(!$order)return redirect()->to('/admin/pesanan')->with('error','Pesanan tidak ditemukan.');
        $items=$db->table('pesanan_item')->where('pesanan_id',$id)->get()->getResultArray();$events=[];
        foreach($db->query('SELECT r.terjadi_pada AS waktu,CONCAT(\'Status \',COALESCE(r.dari_status,\'-\'),\' menjadi \',r.ke_status) AS aksi,u.nama AS pelaku,r.alasan AS rincian FROM riwayat_status_pesanan r LEFT JOIN pengguna u ON u.id=r.diubah_oleh WHERE r.pesanan_id=?',[$id])->getResultArray() as $e)$events[]=$e;
        foreach($db->query('SELECT a.terjadi_pada AS waktu,a.aksi,u.nama AS pelaku,COALESCE(a.data_baru,\'\') AS rincian FROM audit_log a LEFT JOIN pengguna u ON u.id=a.pengguna_id WHERE a.entitas=\'pesanan\' AND a.entitas_id=? AND a.aksi NOT LIKE \'db\\_%\' ESCAPE \'\\\\\'',[$id])->getResultArray() as $e)$events[]=$e;
        foreach($db->query('SELECT k.created_at AS waktu,CONCAT(\'Keputusan \',k.jenis,\' tingkat \',k.tingkat,\': \',k.keputusan) AS aksi,u.nama AS pelaku,k.alasan AS rincian FROM keputusan_dokumen k JOIN pengguna u ON u.id=k.pelaku_id WHERE (k.jenis=\'pembayaran\' AND k.dokumen_id=?) OR (k.jenis=\'retur\' AND k.dokumen_id IN (SELECT id FROM permintaan_retur WHERE pesanan_id=?))',[$id,$id])->getResultArray() as $e)$events[]=$e;
        foreach($db->query('SELECT b.created_at AS waktu,\'Bukti pembayaran diunggah\' AS aksi,u.nama AS pelaku,b.mime AS rincian FROM bukti_pembayaran b LEFT JOIN pesanan p ON p.id=b.pesanan_id LEFT JOIN pengguna u ON u.id=p.pengguna_id WHERE b.pesanan_id=?',[$id])->getResultArray() as $e)$events[]=$e;
        usort($events,static fn($a,$b)=>strcmp((string)$a['waktu'],(string)$b['waktu']));
        $comments=$db->query('SELECT c.*,u.nama AS penulis,d.nama AS penghapus FROM komentar_pesanan c JOIN pengguna u ON u.id=c.pengguna_id LEFT JOIN pengguna d ON d.id=c.dihapus_oleh WHERE c.pesanan_id=? ORDER BY c.id',[$id])->getResultArray();
        return view('admin/order_detail',['title'=>'Pesanan '.$order['nomor'],'order'=>$order,'items'=>$items,'events'=>$events,'comments'=>$comments]);
    }
    public function users()
    {
        $users=db_connect()->table('pengguna')->select('id,nama,email,no_wa,peran,aktif,created_at')->where('deleted_at',null)->orderBy('created_at','DESC')->get()->getResultArray();
        $canSeePii=(new \App\Libraries\Authorization())->hasPermission((int)session('user_id'),'member.pii.view');
        if($canSeePii)db_connect()->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>'pii_viewed','entitas'=>'pengguna','data_baru'=>json_encode(['halaman'=>'daftar_pengguna','jumlah'=>count($users)]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        if(!$canSeePii){foreach($users as &$user){$user['email']=\App\Libraries\DataMasker::email((string)$user['email']);$user['no_wa']=\App\Libraries\DataMasker::phone((string)($user['no_wa']??''));}unset($user);}
        return view('admin/users',['title'=>'Kelola Pengguna','users'=>$users,'canSeePii'=>$canSeePii]);
    }
    public function changeUserStatus(int $id): RedirectResponse
    {
        $db=db_connect();$target=$db->table('pengguna')->where('id',$id)->get()->getRowArray();$reason=trim((string)$this->request->getPost('alasan'));$active=(int)$this->request->getPost('aktif');
        if(!$target)return redirect()->back()->with('error','Pengguna tidak ditemukan.');
        if($id===(int)session('user_id')||$target['peran']==='admin_utama')return redirect()->back()->with('error','Akun Admin Utama atau akun sendiri tidak dapat diubah melalui menu ini.');
        if(!in_array($active,[0,1],true)||mb_strlen($reason)<5)return redirect()->back()->with('error','Status atau alasan tidak valid. Alasan minimal 5 karakter.');
        if((int)$target['aktif']===$active)return redirect()->back()->with('error','Status akun tidak berubah.');
        $db->transBegin();$db->table('pengguna')->where('id',$id)->update(['aktif'=>$active,'updated_at'=>date('Y-m-d H:i:s')]);
        $db->table('riwayat_status_akun')->insert(['pengguna_id'=>$id,'diubah_oleh'=>session('user_id'),'status_lama'=>(int)$target['aktif'],'status_baru'=>$active,'alasan'=>$reason,'terjadi_pada'=>date('Y-m-d H:i:s')]);
        if(!$active){$db->table('sesi_akun')->where('pengguna_id',$id)->delete();$db->table('perangkat_tepercaya')->where('pengguna_id',$id)->delete();}
        $db->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>$active?'account_reactivated':'account_deactivated','entitas'=>'pengguna','entitas_id'=>$id,'data_lama'=>json_encode(['aktif'=>(int)$target['aktif']]),'data_baru'=>json_encode(['aktif'=>$active,'alasan'=>$reason]),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Perubahan status gagal disimpan.');}$db->transCommit();return redirect()->to('/admin/pengguna')->with('success','Status akun berhasil diperbarui.');
    }
}
