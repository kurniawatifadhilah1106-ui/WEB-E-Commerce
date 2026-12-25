<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Libraries\CurrencyConverter;
use CodeIgniter\HTTP\RedirectResponse;
class MasterDataController extends BaseController
{
    public function index()
    {
        $db=db_connect();$q=trim((string)$this->request->getGet('q'));$page=max(1,(int)$this->request->getGet('page'));$perPage=20;
        $cb=$db->table('kategori_produk')->where('deleted_at',null);if($q!=='')$cb->like('nama',$q);$total=(clone $cb)->countAllResults();$pages=max(1,(int)ceil($total/$perPage));
        $categories=$cb->orderBy('nama')->get($perPage,($page-1)*$perPage)->getResultArray();
        $products=$db->table('produk')->select('id,nama_id,slug,harga,stok,kategori_id,deleted_at')->orderBy('nama_id')->limit(200)->get()->getResultArray();
        $archivedCategories=$db->table('kategori_produk')->where('deleted_at !=',null)->orderBy('nama')->get()->getResultArray();
        return view('admin/master_data',['title'=>'Data Induk','q'=>$q,'page'=>$page,'pages'=>$pages,'total'=>$total,'categories'=>$categories,'archivedCategories'=>$archivedCategories,'products'=>$products]);
    }
    public function saveCategory(): RedirectResponse
    {
        $id=(int)$this->request->getPost('id');$name=trim((string)$this->request->getPost('nama'));$parent=(int)$this->request->getPost('induk_id');
        if(mb_strlen($name)<2||mb_strlen($name)>120)return redirect()->back()->with('error','Nama kategori harus 2–120 karakter.');
        $db=db_connect();if($parent){$parentRow=$db->table('kategori_produk')->where('id',$parent)->where('deleted_at',null)->get()->getRowArray();if(!$parentRow||$parent===$id)return redirect()->back()->with('error','Kategori induk tidak valid.');$cursor=$parent;$seen=[];while($cursor){if($cursor===$id&&$id)return redirect()->back()->with('error','Relasi kategori membentuk siklus.');if(isset($seen[$cursor]))return redirect()->back()->with('error','Hierarki kategori memiliki siklus.');$seen[$cursor]=true;$node=$db->table('kategori_produk')->select('induk_id')->where('id',$cursor)->get()->getRowArray();$cursor=(int)($node['induk_id']??0);}}
        $slug=url_title($name,'-',true);$exists=$db->table('kategori_produk')->where('slug',$slug)->where('id !=',$id)->countAllResults();if($exists)$slug.='-'.strtolower(bin2hex(random_bytes(3)));
        $data=['nama'=>$name,'slug'=>$slug,'induk_id'=>$parent?:null,'aktif'=>1];if($id)$db->table('kategori_produk')->where('id',$id)->update($data+['updated_at'=>date('Y-m-d H:i:s')]);else$db->table('kategori_produk')->insert($data+['created_at'=>date('Y-m-d H:i:s')]);
        $this->audit('category_saved','kategori_produk',$id?: (int)$db->insertID(),$data);return redirect()->to('/admin/master')->with('success','Kategori tersimpan.');
    }
    public function deleteCategory(int $id): RedirectResponse
    {
        $db=db_connect();$row=$db->table('kategori_produk')->where('id',$id)->where('deleted_at',null)->get()->getRowArray();if(!$row)return redirect()->back()->with('error','Kategori tidak ditemukan.');if($db->table('produk')->where('kategori_id',$id)->where('deleted_at',null)->countAllResults()>0)return redirect()->back()->with('error','Kategori masih dipakai produk. Pindahkan produk terlebih dahulu.');
        $db->table('kategori_produk')->where('id',$id)->update(['aktif'=>0,'deleted_at'=>date('Y-m-d H:i:s')]);$this->audit('category_soft_deleted','kategori_produk',$id,['nama'=>$row['nama']]);return redirect()->to('/admin/master')->with('success','Kategori diarsipkan.');
    }
    public function restoreCategory(int $id): RedirectResponse
    {
        $db=db_connect();if(!$db->table('kategori_produk')->where('id',$id)->countAllResults())return redirect()->back()->with('error','Kategori tidak ditemukan.');$db->table('kategori_produk')->where('id',$id)->update(['aktif'=>1,'deleted_at'=>null,'updated_at'=>date('Y-m-d H:i:s')]);$this->audit('category_restored','kategori_produk',$id,[]);return redirect()->to('/admin/master')->with('success','Kategori dipulihkan.');
    }
    public function categoryTree()
    {
        $root=(int)$this->request->getGet('id');
        $sql="WITH RECURSIVE pohon AS (SELECT id,nama,induk_id,0 AS tingkat,CAST(LPAD(id,10,'0') AS CHAR(1000)) AS jalur FROM kategori_produk WHERE deleted_at IS NULL AND ((? = 0 AND induk_id IS NULL) OR id = ?) UNION ALL SELECT c.id,c.nama,c.induk_id,p.tingkat+1,CONCAT(p.jalur,'/',LPAD(c.id,10,'0')) FROM kategori_produk c JOIN pohon p ON c.induk_id=p.id WHERE c.deleted_at IS NULL) SELECT id,nama,induk_id,tingkat FROM pohon ORDER BY jalur";
        return $this->response->setJSON(db_connect()->query($sql,[$root,$root])->getResultArray());
    }
    public function importProducts(): RedirectResponse
    {
        $file=$this->request->getFile('csv');
        if(\App\Libraries\UploadGuard::problem($file,['text/plain','text/csv','application/csv','application/vnd.ms-excel'],['csv'],2*1024*1024)!==null)return redirect()->back()->with('error','Pilih CSV valid maksimal 2 MB.');
        $handle=fopen($file->getTempName(),'rb');if(!$handle)return redirect()->back()->with('error','Berkas tidak dapat dibaca.');
        $header=fgetcsv($handle);if(!$header){fclose($handle);return redirect()->back()->with('error','CSV kosong.');}$header=array_map(static fn($v)=>strtolower(trim((string)$v)),$header);if(isset($header[0]))$header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);
        if(array_diff(['nama_id','harga','stok'],$header)){fclose($handle);return redirect()->back()->with('error','Kolom wajib: nama_id,harga,stok.');}
        $map=array_flip($header);$rowNo=1;$added=0;$updated=0;$unchanged=0;$errors=[];$db=db_connect();$tx=new \App\Libraries\NestedTransaction($db);$tx->begin();
        while(($row=fgetcsv($handle))!==false){
            $rowNo++;if(count($row)!==count($header)){$errors[]="Baris {$rowNo}: jumlah kolom tidak sesuai.";continue;}
            $name=trim((string)$row[$map['nama_id']]);$price=filter_var($row[$map['harga']],FILTER_VALIDATE_INT);$stock=filter_var($row[$map['stok']],FILTER_VALIDATE_INT);
            if(mb_strlen($name)<2||$price===false||$price<=0||$stock===false||$stock<0){$errors[]="Baris {$rowNo}: nama, harga (>0), atau stok (>=0) tidak valid.";continue;}
            $slug=url_title($name,'-',true);$desc=isset($map['deskripsi_id'])?$row[$map['deskripsi_id']]:'';$cat=isset($map['kategori_id'])&&$row[$map['kategori_id']]!==''?(int)$row[$map['kategori_id']]:null;
            $tx->begin(); // savepoint: hanya baris ini yang dibatalkan bila gagal
            $must=static function($r){if($r===false)throw new \RuntimeException('Perintah basis data gagal');return $r;};
            try{
                $existing=$db->query('SELECT * FROM produk WHERE slug=? AND deleted_at IS NULL FOR UPDATE',[$slug])->getRowArray();$now=date('Y-m-d H:i:s');
                if($existing){
                    $same=(int)$existing['harga']===$price&&(int)$existing['stok']===$stock&&(string)$existing['deskripsi_id']===(string)$desc&&($cat===null||(int)$existing['kategori_id']===$cat);
                    if($same){$unchanged++;$tx->commit();continue;}
                    $must($db->table('produk')->where('id',$existing['id'])->update(['harga'=>$price,'deskripsi_id'=>$desc!==''?$desc:$existing['deskripsi_id'],'kategori_id'=>$cat??$existing['kategori_id'],'stok'=>$stock,'updated_at'=>$now]));
                    if($stock!==(int)$existing['stok'])$must($db->table('mutasi_stok')->insert(['produk_id'=>$existing['id'],'jenis'=>'penyesuaian','jumlah'=>$stock-(int)$existing['stok'],'stok_sebelum'=>$existing['stok'],'stok_sesudah'=>$stock,'catatan'=>'Impor CSV (perbarui)','dibuat_oleh'=>session('user_id'),'created_at'=>$now]));
                    $updated++;
                }else{
                    $must($db->table('produk')->insert(['nama_id'=>$name,'slug'=>$slug,'harga'=>$price,'stok'=>$stock,'aktif'=>1,'deskripsi_id'=>$desc,'kategori_id'=>$cat,'created_at'=>$now]));$pid=(int)$db->insertID();
                    if($stock>0)$must($db->table('mutasi_stok')->insert(['produk_id'=>$pid,'jenis'=>'masuk','jumlah'=>$stock,'stok_sebelum'=>0,'stok_sesudah'=>$stock,'catatan'=>'Impor CSV','dibuat_oleh'=>session('user_id'),'created_at'=>$now]));
                    $added++;
                }
                $tx->commit();
            }catch(\Throwable $e){$tx->rollback();$errors[]="Baris {$rowNo}: data gagal disimpan (periksa kategori atau nilai).";}
        }
        fclose($handle);$tx->commit();
        session()->setFlashdata('import_result',['success'=>$added+$updated,'errors'=>$errors]);$this->audit('products_imported','produk',null,['ditambah'=>$added,'diperbarui'=>$updated,'tidak_berubah'=>$unchanged,'gagal'=>count($errors)]);
        return redirect()->to('/admin/master')->with('success',"Impor selesai: {$added} produk baru, {$updated} diperbarui, {$unchanged} tidak berubah, ".count($errors).' baris bermasalah.'.($errors?' '.implode(' ',$errors):''));
    }
    public function exportProducts()
    {
        $this->logExport('products_exported');
        $rows=db_connect()->table('produk')->where('deleted_at',null)->orderBy('id')->get()->getResultArray();$fp=fopen('php://temp','r+');fputcsv($fp,['id','nama_id','nama_en','slug','harga','harga_diskon','stok','kategori_id','deskripsi_id','bpom']);foreach($rows as $r)fputcsv($fp,[$r['id'],$r['nama_id'],$r['nama_en'],$r['slug'],$r['harga'],$r['harga_diskon'],$r['stok'],$r['kategori_id'],$r['deskripsi_id'],$r['bpom']]);rewind($fp);$csv=stream_get_contents($fp);fclose($fp);return $this->response->setHeader('Content-Type','text/csv; charset=UTF-8')->setHeader('Content-Disposition','attachment; filename="toko-produk.csv"')->setBody("\xEF\xBB\xBF".$csv);
    }
    public function mergeProducts(): RedirectResponse
    {
        $source=(int)$this->request->getPost('produk_asal_id');$target=(int)$this->request->getPost('produk_tujuan_id');if(!$source||!$target||$source===$target)return redirect()->back()->with('error','Pilih dua produk yang berbeda.');
        $db=db_connect();$db->transBegin();$rows=$db->query('SELECT * FROM produk WHERE id IN (?,?) AND deleted_at IS NULL FOR UPDATE',[$source,$target])->getResultArray();if(count($rows)!==2){$db->transRollback();return redirect()->back()->with('error','Produk asal/tujuan tidak ditemukan.');}$byId=[];foreach($rows as $r)$byId[(int)$r['id']]=$r;$a=$byId[$source];$b=$byId[$target];$before=(int)$b['stok'];$after=$before+(int)$a['stok'];
        $db->table('produk')->where('id',$target)->update(['stok'=>$after,'updated_at'=>date('Y-m-d H:i:s')]);$db->table('produk_foto')->where('produk_id',$source)->update(['produk_id'=>$target]);$db->table('pesanan_item')->where('produk_id',$source)->update(['produk_id'=>$target]);$db->table('reservasi_stok')->where('produk_id',$source)->update(['produk_id'=>$target]);$db->query('UPDATE IGNORE keranjang_item SET produk_id=? WHERE produk_id=?',[$target,$source]);$db->table('keranjang_item')->where('produk_id',$source)->delete();$db->table('produk_sumber_eksternal')->where('produk_id',$source)->update(['produk_id'=>$target]);$db->table('produk')->where('id',$source)->update(['stok'=>0,'aktif'=>0,'deleted_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);if((int)$a['stok']>0)$db->table('mutasi_stok')->insert(['produk_id'=>$source,'jenis'=>'penyesuaian','jumlah'=>-(int)$a['stok'],'stok_sebelum'=>$a['stok'],'stok_sesudah'=>0,'catatan'=>'Stok dipindah ke produk #'.$target.' (penggabungan)','dibuat_oleh'=>session('user_id')]);
        $db->table('mutasi_stok')->insert(['produk_id'=>$target,'jenis'=>'masuk','jumlah'=>(int)$a['stok'],'stok_sebelum'=>$before,'stok_sesudah'=>$after,'catatan'=>'Penggabungan produk #'.$source,'dibuat_oleh'=>session('user_id')]);$db->table('penggabungan_produk')->insert(['produk_asal_id'=>$source,'produk_tujuan_id'=>$target,'digabung_oleh'=>session('user_id'),'detail'=>json_encode(['stok_asal'=>$a['stok'],'stok_tujuan_sebelum'=>$before,'stok_tujuan_sesudah'=>$after]),'created_at'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Penggabungan produk gagal.');}$db->transCommit();$this->audit('products_merged','produk',$target,['source'=>$source]);return redirect()->to('/admin/master')->with('success','Produk berhasil digabungkan; pesanan lama dan foto diarahkan ke produk tujuan.');
    }
    public function saveCurrencyRate(): RedirectResponse
    {
        $from=strtoupper(trim((string)$this->request->getPost('kode_asal')));$to=strtoupper(trim((string)$this->request->getPost('kode_tujuan')));$rate=(float)$this->request->getPost('kurs');
        if(!preg_match('/^[A-Z]{3}$/',$from)||!preg_match('/^[A-Z]{3}$/',$to)||$from===$to||$rate<=0)return redirect()->back()->with('error','Kode mata uang atau kurs tidak valid.');
        $start=(string)$this->request->getPost('berlaku_mulai');$time=strtotime($start);if(!$time)return redirect()->back()->with('error','Waktu berlaku tidak valid.');
        $db=db_connect();$startAt=date('Y-m-d H:i:s',$time);$db->transBegin();$db->table('kurs_mata_uang')->where(['kode_asal'=>$from,'kode_tujuan'=>$to,'berlaku_sampai'=>null])->where('berlaku_mulai <',$startAt)->update(['berlaku_sampai'=>$startAt]);
        try{$okRate=$db->table('kurs_mata_uang')->insert(['kode_asal'=>$from,'kode_tujuan'=>$to,'kurs'=>$rate,'berlaku_mulai'=>$startAt]);}catch(\Throwable $e){$okRate=false;}
        if(!$okRate){$db->transRollback();return redirect()->back()->with('error','Kurs ditolak: sudah ada kurs yang berlaku pada rentang tanggal tersebut untuk pasangan mata uang ini.');}$db->transCommit();
        $this->audit('currency_rate_created','kurs_mata_uang',(int)$db->insertID(),['from'=>$from,'to'=>$to,'rate'=>$rate]);return redirect()->to('/admin/master')->with('success','Kurs disimpan.');
    }
    public function convertCurrency()
    {
        try{$amount=(float)$this->request->getGet('nominal');$from=(string)$this->request->getGet('dari');$to=(string)$this->request->getGet('ke');$at=null;$orderNo=(string)$this->request->getGet('pesanan');$dateParam=(string)$this->request->getGet('tanggal');if($orderNo!==''){$o=db_connect()->table('pesanan')->select('created_at')->where('nomor',$orderNo)->get()->getRowArray();if(!$o)throw new \InvalidArgumentException('Pesanan tidak ditemukan.');$at=$o['created_at'];}elseif($dateParam!==''){$ts=strtotime($dateParam);if(!$ts)throw new \InvalidArgumentException('Tanggal tidak valid.');$at=date('Y-m-d H:i:s',$ts);}$result=(new CurrencyConverter())->convert($amount,$from,$to,$at);return $this->response->setJSON(['nominal'=>$amount,'dari'=>strtoupper($from),'ke'=>strtoupper($to),'hasil'=>$result]);}catch(\Throwable $e){return $this->response->setStatusCode(422)->setJSON(['error'=>$e->getMessage()]);}
    }
    private function audit(string $action,string $entity,?int $id,array $data):void
    {
        db_connect()->table('audit_log')->insert(['pengguna_id'=>session('user_id'),'aksi'=>$action,'entitas'=>$entity,'entitas_id'=>$id,'data_baru'=>json_encode($data),'terjadi_pada'=>date('Y-m-d H:i:s')]);
    }
}
