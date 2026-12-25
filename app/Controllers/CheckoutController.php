<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Libraries\AuthSecurity;
use CodeIgniter\HTTP\RedirectResponse;
class CheckoutController extends BaseController
{
    private function cartKey(): string
    {
        if(!session()->has('cart_key'))session()->set('cart_key',bin2hex(random_bytes(32)));
        return (string)session('cart_key');
    }
    private function cartId(): int
    {
        $db=db_connect();$key=$this->cartKey();$row=$db->table('keranjang')->where('session_key',$key)->get()->getRowArray();
        if($row)return (int)$row['id'];
        $db->table('keranjang')->insert(['session_key'=>$key,'pengguna_id'=>session('user_id')?:null,'created_at'=>date('Y-m-d H:i:s')]);
        return (int)$db->insertID();
    }
    public function add(): RedirectResponse
    {
        $id=(int)$this->request->getPost('produk_id');$qty=max(1,min(99,(int)$this->request->getPost('jumlah')));$db=db_connect();
        $product=$db->table('produk')->where(['id'=>$id,'aktif'=>1])->where('deleted_at',null)->get()->getRowArray();
        if(!$product)return redirect()->back()->with('error','Produk tidak tersedia.');
        $cart=$this->cartId();$old=$db->table('keranjang_item')->where(['keranjang_id'=>$cart,'produk_id'=>$id])->get()->getRowArray();$newQty=$qty+(int)($old['jumlah']??0);
        if((int)$product['stok']<$newQty)return redirect()->back()->with('error','Stok tidak mencukupi untuk jumlah di keranjang.');
        if($old)$db->table('keranjang_item')->where('id',$old['id'])->update(['jumlah'=>$newQty]);else$db->table('keranjang_item')->insert(['keranjang_id'=>$cart,'produk_id'=>$id,'jumlah'=>$qty]);
        return redirect()->to('/keranjang')->with('success','Produk ditambahkan ke keranjang.');
    }
    public function index()
    {
        $items=db_connect()->table('keranjang_item i')->select('i.*,p.nama_id,p.slug,p.harga,p.harga_diskon,p.stok')->join('produk p','p.id=i.produk_id')->where('i.keranjang_id',$this->cartId())->get()->getResultArray();
        return view('store/cart',['title'=>'Keranjang','items'=>$items]);
    }
    public function update(): RedirectResponse
    {
        $id=(int)$this->request->getPost('item_id');$qty=(int)$this->request->getPost('jumlah');$db=db_connect();
        $item=$db->table('keranjang_item i')->join('keranjang k','k.id=i.keranjang_id')->where('i.id',$id)->where('k.session_key',$this->cartKey())->select('i.*')->get()->getRowArray();
        if(!$item)return redirect()->to('/keranjang');
        if($qty<1)$db->table('keranjang_item')->delete(['id'=>$id]);
        else{$product=$db->table('produk')->where('id',$item['produk_id'])->get()->getRowArray();if(!$product||(int)$product['stok']<$qty)return redirect()->back()->with('error','Jumlah melebihi stok tersedia.');$db->table('keranjang_item')->where('id',$id)->update(['jumlah'=>min(99,$qty)]);}
        return redirect()->to('/keranjang');
    }
    public function checkoutForm()
    {
        if(!session('user_id'))return redirect()->to('/masuk')->with('error','Masuk terlebih dahulu untuk checkout.');
        $items=$this->items();if(!$items)return redirect()->to('/keranjang')->with('error','Keranjang kosong.');
        $idempotency=AuthSecurity::createToken();session()->set('checkout_idempotency',$idempotency);
        return view('store/checkout',['title'=>'Checkout','items'=>$items,'idempotency'=>$idempotency,'couriers'=>db_connect()->table('referensi_kurir')->where('aktif',1)->orderBy('nama')->get()->getResultArray()]);
    }
    private function items(): array
    {
        return db_connect()->table('keranjang_item i')->select('i.*,p.id AS produk_id,p.nama_id,p.harga,p.harga_diskon,p.stok')->join('produk p','p.id=i.produk_id')->where('i.keranjang_id',$this->cartId())->get()->getResultArray();
    }
    public function checkout(): RedirectResponse
    {
        if(!session('user_id'))return redirect()->to('/masuk');
        $rules=['nama'=>'required|max_length[150]','no_wa'=>'required|max_length[30]','alamat'=>'required','provinsi'=>'required','kota'=>'required','kecamatan'=>'required','kurir'=>'required|max_length[50]'];
        if(!$this->validate($rules))return redirect()->back()->withInput()->with('errors',$this->validator->getErrors());
        $db=db_connect();$courier=$db->table('referensi_kurir')->where(['kode'=>$this->request->getPost('kurir'),'aktif'=>1])->get()->getRowArray();if(!$courier)return redirect()->back()->withInput()->with('error','Kurir tidak tersedia.');
        $currentPeriodLocked=$db->table('status_periode')->where(['tahun'=>(int)date('Y'),'bulan'=>(int)date('n'),'dikunci'=>1])->countAllResults();if($currentPeriodLocked)return redirect()->back()->with('error','Periode transaksi saat ini sedang dikunci.');
        $cartId=$this->cartId();$requestKey=(string)$this->request->getPost('idempotency_key');if(!preg_match('/^[a-f0-9]{64}$/',$requestKey))return redirect()->back()->with('error','Kunci checkout tidak valid. Muat ulang halaman.');
        $existing=$db->table('idempotensi_request')->where(['pengguna_id'=>session('user_id'),'request_key'=>$requestKey])->get()->getRowArray();if($existing){$result=json_decode((string)$existing['hasil'],true);return redirect()->to('/pesanan/'.($result['nomor']??''));}
        $db->transBegin();
        try{
            $items=$db->query('SELECT i.produk_id,i.jumlah,p.nama_id,p.harga,p.harga_diskon,p.stok FROM keranjang_item i JOIN produk p ON p.id=i.produk_id WHERE i.keranjang_id=? AND p.aktif=1 AND p.deleted_at IS NULL FOR UPDATE',[$cartId])->getResultArray();
            if(!$items)throw new \RuntimeException('Keranjang kosong atau produk tidak tersedia.');
            $subtotal=0;
            foreach($items as $item){if((int)$item['stok']<(int)$item['jumlah'])throw new \RuntimeException('Stok '.$item['nama_id'].' tidak mencukupi.');$subtotal+=(int)($item['harga_diskon']?:$item['harga'])*(int)$item['jumlah'];}
            $discount=0;$voucher=null;$voucherCode=strtoupper(trim((string)$this->request->getPost('kode_voucher')));
            if($voucherCode!==''){
                $voucher=$db->query('SELECT * FROM voucher WHERE kode=? AND aktif=1 FOR UPDATE',[$voucherCode])->getRowArray();$nowCheck=date('Y-m-d H:i:s');
                if(!$voucher||($voucher['mulai_pada']&&$voucher['mulai_pada']>$nowCheck)||($voucher['berakhir_pada']&&$voucher['berakhir_pada']<$nowCheck)||(int)$voucher['minimal_belanja']>$subtotal||($voucher['kuota_total']!==null&&(int)$voucher['kuota_terpakai']>=(int)$voucher['kuota_total']))throw new \RuntimeException('Voucher tidak berlaku untuk transaksi ini.');
                $used=$db->table('penggunaan_voucher')->where(['voucher_id'=>$voucher['id'],'pengguna_id'=>session('user_id')])->countAllResults();if($used>=(int)$voucher['batas_per_pengguna'])throw new \RuntimeException('Batas penggunaan voucher untuk akun ini telah tercapai.');
                $discount=$voucher['jenis']==='persen'?(int)floor($subtotal*(int)$voucher['nilai']/100):(int)$voucher['nilai'];if($voucher['maks_diskon']!==null)$discount=min($discount,(int)$voucher['maks_diskon']);$discount=min($subtotal,max(0,$discount));
            }
            $total=$subtotal-$discount;$now=date('Y-m-d H:i:s');$expires=date('Y-m-d H:i:s',time()+86400);$number='ORD-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
            $db->table('pesanan')->insert(['pengguna_id'=>session('user_id'),'nomor'=>$number,'token'=>hash('sha256',random_bytes(32)),'nama'=>trim((string)$this->request->getPost('nama')),'no_wa'=>trim((string)$this->request->getPost('no_wa')),'alamat'=>trim((string)$this->request->getPost('alamat')),'provinsi'=>trim((string)$this->request->getPost('provinsi')),'kota'=>trim((string)$this->request->getPost('kota')),'kecamatan'=>trim((string)$this->request->getPost('kecamatan')),'kode_pos'=>$this->request->getPost('kode_pos'),'kurir'=>$courier['kode'],'catatan'=>$this->request->getPost('catatan'),'subtotal'=>0,'diskon'=>0,'ongkir'=>0,'total'=>0,'status'=>'menunggu_pembayaran','batas_waktu'=>$expires,'created_at'=>$now,'updated_at'=>$now]);
            $orderId=(int)$db->insertID();
            if($voucher){$db->table('voucher')->where('id',$voucher['id'])->update(['kuota_terpakai'=>(int)$voucher['kuota_terpakai']+1,'updated_at'=>$now]);$db->table('penggunaan_voucher')->insert(['voucher_id'=>$voucher['id'],'pengguna_id'=>session('user_id'),'pesanan_id'=>$orderId,'diskon'=>$discount,'created_at'=>$now]);}
            foreach($items as $item){$productId=(int)$item['produk_id'];$qty=(int)$item['jumlah'];$price=(int)($item['harga_diskon']?:$item['harga']);$before=(int)$item['stok'];$after=$before-$qty;
                $db->table('pesanan_item')->insert(['pesanan_id'=>$orderId,'produk_id'=>$productId,'nama_produk'=>$item['nama_id'],'harga_satuan'=>$price,'jumlah'=>$qty,'subtotal'=>$price*$qty,'created_at'=>$now]);
                $db->query('CALL sp_reservasi_produk(?,?,?, ?, @sp_ok, @sp_message, @sp_code)',[$orderId,$productId,$qty,session('user_id')]);$result=$db->query('SELECT @sp_ok AS ok,@sp_message AS pesan,@sp_code AS kode')->getRowArray();if(!(int)($result['ok']??0))throw new \RuntimeException(\App\Libraries\StockErrorMessage::forCode((string)($result['kode']??''),(string)($result['pesan']??'')));
            }
            $db->table('pesanan')->where('id',$orderId)->update(['diskon'=>$discount,'total'=>$subtotal-$discount,'updated_at'=>$now]);
            $db->table('riwayat_status_pesanan')->insert(['pesanan_id'=>$orderId,'dari_status'=>null,'ke_status'=>'menunggu_pembayaran','diubah_oleh'=>session('user_id'),'alasan'=>'Pesanan dibuat','terjadi_pada'=>$now]);
            $db->table('keranjang_item')->where('keranjang_id',$cartId)->delete();
            $db->table('idempotensi_request')->insert(['pengguna_id'=>session('user_id'),'request_key'=>$requestKey,'operasi'=>'checkout','hasil'=>json_encode(['nomor'=>$number]),'created_at'=>$now]);
            if($db->transStatus()===false)throw new \RuntimeException('Transaksi database gagal.');$db->transCommit();
            \App\Libraries\WebhookPublisher::publish((int)session('user_id'),'pesanan.dibuat',['nomor'=>$number,'total'=>(int)$total]);
            return redirect()->to('/pesanan/'.$number)->with('success','Pesanan berhasil dibuat.');
        }catch(\Throwable $e){$db->transRollback();$existing=$db->table('idempotensi_request')->where(['pengguna_id'=>session('user_id'),'request_key'=>$requestKey])->get()->getRowArray();if($existing){$result=json_decode((string)$existing['hasil'],true);return redirect()->to('/pesanan/'.($result['nomor']??''));}log_message('error','Checkout gagal: '.$e->getMessage());return redirect()->back()->withInput()->with('error',$e->getMessage());}
    }
    public function uploadUnboxingVideo(string $number): RedirectResponse
    {
        $db=db_connect();$order=$db->table('pesanan')->where(['nomor'=>$number,'pengguna_id'=>session('user_id')])->get()->getRowArray();if(!$order||!in_array($order['status'],['dikirim','selesai'],true))return redirect()->back()->with('error','Video unboxing hanya dapat diunggah untuk pesanan yang dikirim/selesai.');
        $file=$this->request->getFile('video');$allowed=['video/mp4','video/quicktime','video/x-matroska'];if(\App\Libraries\UploadGuard::problem($file,$allowed,['mp4','mov','mkv'],500*1024*1024)!==null)return redirect()->back()->with('error','Video harus MP4, MOV, atau MKV maksimal 500 MB.');
        $filename=bin2hex(random_bytes(20)).'.'.strtolower($file->getExtension());$dir=WRITEPATH.'uploads/private/unboxing';if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))return redirect()->back()->with('error','Folder video tidak tersedia.');$mime=(string)$file->getMimeType();$size=(int)$file->getSize();if(!$file->move($dir,$filename))return redirect()->back()->with('error','Video gagal diunggah.');
        $db->table('video_unboxing')->insert(['pesanan_id'=>$order['id'],'pengguna_id'=>session('user_id'),'berkas'=>$filename,'mime'=>$mime,'ukuran'=>$size,'hapus_setelah'=>date('Y-m-d H:i:s',strtotime('+6 months')),'created_at'=>date('Y-m-d H:i:s')]);return redirect()->to('/pesanan/'.$number)->with('success','Video unboxing berhasil disimpan. Video akan dihapus otomatis setelah 6 bulan.');
    }

    public function createRecurring(string $number): RedirectResponse
    {
        $db=db_connect();$order=$db->table('pesanan')->where(['nomor'=>$number,'pengguna_id'=>session('user_id')])->get()->getRowArray();
        if(!$order||$order['status']!=='selesai')return redirect()->back()->with('error','Pesanan harus selesai sebelum dijadwalkan berulang.');
        $interval=(int)$this->request->getPost('interval_hari');if($interval<7||$interval>365)return redirect()->back()->with('error','Interval pesanan berulang harus 7–365 hari.');
        $items=$db->table('pesanan_item')->where('pesanan_id',$order['id'])->get()->getResultArray();if(!$items)return redirect()->back()->with('error','Rincian pesanan kosong.');
        $detail=['nama'=>$order['nama'],'no_wa'=>$order['no_wa'],'alamat'=>$order['alamat'],'provinsi'=>$order['provinsi'],'kota'=>$order['kota'],'kecamatan'=>$order['kecamatan'],'kode_pos'=>$order['kode_pos'],'kurir'=>$order['kurir'],'catatan'=>$order['catatan'],'items'=>array_map(static fn($i)=>['produk_id'=>$i['produk_id'],'nama_produk'=>$i['nama_produk'],'harga_satuan'=>$i['harga_satuan'],'jumlah'=>$i['jumlah']],$items)];
        $db->table('pesanan_berulang')->insert(['pengguna_id'=>session('user_id'),'detail'=>json_encode($detail,JSON_UNESCAPED_UNICODE),'interval_hari'=>$interval,'berikutnya'=>date('Y-m-d H:i:s',time()+$interval*86400),'aktif'=>1,'pesanan_terakhir_id'=>$order['id'],'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
        return redirect()->to('/pesanan/'.$number)->with('success','Pesanan berulang berhasil dijadwalkan. Pesanan berikutnya dibuat saat jadwal tiba.');
    }

    public function requestReturn(string $number): RedirectResponse
    {
        $db=db_connect();$order=$db->table('pesanan')->where(['nomor'=>$number,'pengguna_id'=>session('user_id')])->get()->getRowArray();
        if(!$order||!$order['tanggal_resi']||!in_array($order['status'],['dikirim','selesai'],true)||time()>strtotime((string)$order['tanggal_resi'])+10*86400)return redirect()->back()->with('error','Pengajuan retur/refund hanya tersedia maksimal 10 hari sejak resi diterbitkan.');
        $existing=$db->table('permintaan_retur')->where('pesanan_id',$order['id'])->whereNotIn('status',['ditolak','dibatalkan'])->countAllResults();if($existing)return redirect()->back()->with('error','Sudah ada permintaan retur yang masih diproses.');
        $reason=trim((string)$this->request->getPost('alasan'));if(mb_strlen($reason)<10)return redirect()->back()->with('error','Alasan minimal 10 karakter.');
        $posted=$this->request->getPost('items');$posted=is_array($posted)?$posted:[];
        $items=$db->table('pesanan_item')->where('pesanan_id',$order['id'])->get()->getResultArray();$lines=[];$total=0;
        foreach($items as $item){
            $qty=(int)($posted[$item['id']]??0);if($qty<1)continue;
            $returned=(int)($db->query('SELECT COALESCE(SUM(ri.jumlah),0) AS n FROM retur_item ri JOIN permintaan_retur r ON r.id=ri.retur_id WHERE ri.pesanan_item_id=? AND r.status IN (\'diajukan\',\'disetujui\',\'selesai\')',[$item['id']])->getRowArray()['n']??0);
            if($qty>(int)$item['jumlah']-$returned)return redirect()->back()->with('error','Jumlah retur untuk '.$item['nama_produk'].' melebihi sisa yang bisa diretur ('.((int)$item['jumlah']-$returned).').');
            $lines[]=['pesanan_item_id'=>$item['id'],'jumlah'=>$qty,'nominal'=>$qty*(int)$item['harga_satuan']];$total+=$qty*(int)$item['harga_satuan'];
        }
        if(!$lines)return redirect()->back()->with('error','Pilih minimal satu barang dan jumlah yang akan diretur.');
        $now=date('Y-m-d H:i:s');$db->transBegin();
        $db->table('permintaan_retur')->insert(['pesanan_id'=>$order['id'],'jenis'=>'refund_sebagian','alasan'=>$reason,'status'=>'diajukan','created_at'=>$now,'updated_at'=>$now]);$returId=(int)$db->insertID();
        foreach($lines as $line)$db->table('retur_item')->insert($line+['retur_id'=>$returId]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Permintaan retur gagal disimpan.');}$db->transCommit();
        return redirect()->to('/pesanan/'.$number)->with('success','Permintaan retur/refund (Rp'.number_format($total,0,',','.').') dikirim untuk ditinjau admin.');
    }
    public function uploadReturnEvidence(string $number): RedirectResponse
    {
        $db=db_connect();$order=$db->table('pesanan')->where(['nomor'=>$number,'pengguna_id'=>session('user_id')])->get()->getRowArray();if(!$order)return redirect()->back()->with('error','Pesanan tidak ditemukan.');
        $retur=$db->table('permintaan_retur')->where('pesanan_id',$order['id'])->where('status','diajukan')->orderBy('id','DESC')->get()->getRowArray();if(!$retur)return redirect()->back()->with('error','Permintaan retur tidak ditemukan.');
        $file=$this->request->getFile('bukti');$allowed=['image/jpeg','image/png','video/mp4','video/quicktime','application/pdf'];if(\App\Libraries\UploadGuard::problem($file,$allowed,['jpg','jpeg','png','mp4','mov','pdf'],50*1024*1024)!==null)return redirect()->back()->with('error','Bukti harus JPG, PNG, MP4, MOV, atau PDF maksimal 50 MB.');
        $filename=bin2hex(random_bytes(20)).'.'.strtolower($file->getExtension());$dir=WRITEPATH.'uploads/private/returns';if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))return redirect()->back()->with('error','Folder bukti retur tidak tersedia.');$mime=(string)$file->getMimeType();$size=(int)$file->getSize();if(!$file->move($dir,$filename))return redirect()->back()->with('error','Bukti retur gagal diunggah.');
        $db->table('lampiran_retur')->insert(['retur_id'=>$retur['id'],'berkas'=>$filename,'mime'=>$mime,'ukuran'=>$size,'created_at'=>date('Y-m-d H:i:s')]);return redirect()->to('/pesanan/'.$number)->with('success','Bukti retur berhasil diunggah.');
    }

    public function confirmReceived(string $number): RedirectResponse
    {
        $db=db_connect();$db->transBegin();$order=$db->query('SELECT * FROM pesanan WHERE nomor=? AND pengguna_id=? FOR UPDATE',[$number,session('user_id')])->getRowArray();
        if(!$order||$order['status']!=='dikirim'){$db->transRollback();return redirect()->back()->with('error','Pesanan belum dapat dikonfirmasi diterima.');}$periodLocked=$db->table('status_periode')->where(['tahun'=>(int)date('Y',strtotime($order['created_at'])),'bulan'=>(int)date('n',strtotime($order['created_at'])),'dikunci'=>1])->countAllResults();if($periodLocked){$db->transRollback();return redirect()->back()->with('error','Periode pesanan telah dikunci.');}
        $now=date('Y-m-d H:i:s');$db->table('pesanan')->where('id',$order['id'])->update(['status'=>'selesai','diterima_pada'=>$now,'updated_at'=>$now]);$db->table('pengiriman')->where('pesanan_id',$order['id'])->update(['status'=>'diterima','diterima_pada'=>$now,'updated_at'=>$now]);$db->table('riwayat_status_pesanan')->insert(['pesanan_id'=>$order['id'],'dari_status'=>'dikirim','ke_status'=>'selesai','diubah_oleh'=>session('user_id'),'alasan'=>'Pembeli mengonfirmasi pesanan diterima','terjadi_pada'=>$now]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Konfirmasi gagal.');}$db->transCommit();return redirect()->to('/pesanan/'.$number)->with('success','Pesanan ditandai selesai.');
    }

    public function uploadPaymentProof(string $number): RedirectResponse
    {
        $db=db_connect();$order=$db->table('pesanan')->where(['nomor'=>$number,'pengguna_id'=>session('user_id')])->get()->getRowArray();
        if(!$order)return redirect()->to('/akun')->with('error','Pesanan tidak ditemukan.');
        $periodLocked=$db->table('status_periode')->where(['tahun'=>(int)date('Y',strtotime($order['created_at'])),'bulan'=>(int)date('n',strtotime($order['created_at'])),'dikunci'=>1])->countAllResults();
        if($periodLocked||$order['status']!=='menunggu_pembayaran'||strtotime((string)$order['batas_waktu'])<time())return redirect()->back()->with('error','Batas unggah bukti pembayaran sudah berakhir atau periode terkunci.');
        $file=$this->request->getFile('bukti');$allowed=['image/jpeg','image/png','application/pdf'];
        if(\App\Libraries\UploadGuard::problem($file,$allowed,['jpg','jpeg','png','pdf'],5*1024*1024)!==null)return redirect()->back()->with('error','Bukti harus JPG, PNG, atau PDF maksimal 5 MB, dengan nama dan isi berkas yang sesuai.');
        $extension=strtolower($file->getExtension());$filename=bin2hex(random_bytes(20)).'.'.$extension;$directory=WRITEPATH.'uploads/private/payments';if(!is_dir($directory)&&!mkdir($directory,0700,true)&&!is_dir($directory))return redirect()->back()->with('error','Folder bukti pembayaran tidak dapat dibuat.');
        $mime=(string)$file->getMimeType();$size=(int)$file->getSize();if(!$file->move($directory,$filename))return redirect()->back()->with('error','Bukti pembayaran gagal diunggah.');
        $now=date('Y-m-d H:i:s');$db->transBegin();
        $db->table('bukti_pembayaran')->insert(['pesanan_id'=>$order['id'],'berkas'=>$filename,'mime'=>$mime,'ukuran'=>$size,'created_at'=>$now]);
        $db->table('pembayaran')->insert(['pesanan_id'=>$order['id'],'metode'=>'transfer_manual','nominal'=>$order['total'],'status'=>'menunggu','bukti'=>$filename,'catatan'=>'Bukti menunggu verifikasi admin','created_at'=>$now,'updated_at'=>$now]);
        if($db->transStatus()===false){$db->transRollback();@unlink($directory.DIRECTORY_SEPARATOR.$filename);return redirect()->back()->with('error','Bukti gagal disimpan.');}$db->transCommit();
        return redirect()->to('/pesanan/'.$number)->with('success','Bukti pembayaran berhasil dikirim dan menunggu verifikasi.');
    }
    public function simulatePayment(string $number): RedirectResponse
    {
        if(ENVIRONMENT!=='development'||!filter_var(env('toko.allowPaymentSimulation',false),FILTER_VALIDATE_BOOLEAN))throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $db=db_connect();$db->transBegin();$order=$db->query('SELECT * FROM pesanan WHERE nomor=? AND pengguna_id=? FOR UPDATE',[$number,session('user_id')])->getRowArray();
        if(!$order||$order['status']!=='menunggu_pembayaran'){$db->transRollback();return redirect()->back()->with('error','Pesanan tidak dapat disimulasikan.');}$periodLocked=$db->table('status_periode')->where(['tahun'=>(int)date('Y',strtotime($order['created_at'])),'bulan'=>(int)date('n',strtotime($order['created_at'])),'dikunci'=>1])->countAllResults();if($periodLocked){$db->transRollback();return redirect()->back()->with('error','Periode pesanan telah dikunci.');}
        $now=date('Y-m-d H:i:s');$db->table('pembayaran')->insert(['pesanan_id'=>$order['id'],'metode'=>'simulasi','provider_ref'=>'SIM-'.bin2hex(random_bytes(6)),'nominal'=>$order['total'],'status'=>'dibayar','catatan'=>'Pembayaran simulasi lingkungan development; bukan transaksi uang nyata.','created_at'=>$now,'updated_at'=>$now]);
        $db->table('pesanan')->where('id',$order['id'])->update(['status'=>'dibayar','updated_at'=>$now]);$db->table('reservasi_stok')->where('pesanan_id',$order['id'])->where('status','aktif')->update(['status'=>'terpakai']);$db->table('riwayat_status_pesanan')->insert(['pesanan_id'=>$order['id'],'dari_status'=>'menunggu_pembayaran','ke_status'=>'dibayar','diubah_oleh'=>session('user_id'),'alasan'=>'Pembayaran simulasi development','terjadi_pada'=>$now]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Simulasi gagal.');}$db->transCommit();return redirect()->to('/pesanan/'.$number)->with('success','Pembayaran simulasi berhasil. Tidak ada uang nyata yang diproses.');
    }

    public function printOrder(string $number)
    {
        $db=db_connect();$order=$db->table('pesanan')->where('nomor',$number)->where('pengguna_id',session('user_id'))->get()->getRowArray();if(!$order)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $items=$db->table('pesanan_item')->where('pesanan_id',$order['id'])->get()->getResultArray();return view('store/print_order',['title'=>'Invoice '.$number,'order'=>$order,'items'=>$items]);
    }

    public function order(string $number)
    {
        $db=db_connect();$order=$db->table('pesanan')->where('nomor',$number)->where('pengguna_id',session('user_id'))->get()->getRowArray();if(!$order)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $items=$db->table('pesanan_item')->where('pesanan_id',$order['id'])->get()->getResultArray();$proofs=$db->table('bukti_pembayaran')->where('pesanan_id',$order['id'])->orderBy('id','DESC')->get()->getResultArray();$videos=$db->table('video_unboxing')->where('pesanan_id',$order['id'])->get()->getResultArray();return view('store/order',['title'=>'Pesanan '.$number,'order'=>$order,'items'=>$items,'proofs'=>$proofs,'videos'=>$videos,'comments'=>$db->query('SELECT c.*,u.nama AS penulis,d.nama AS penghapus FROM komentar_pesanan c JOIN pengguna u ON u.id=c.pengguna_id LEFT JOIN pengguna d ON d.id=c.dihapus_oleh WHERE c.pesanan_id=? ORDER BY c.id',[$order['id']])->getResultArray()]);
    }
}
