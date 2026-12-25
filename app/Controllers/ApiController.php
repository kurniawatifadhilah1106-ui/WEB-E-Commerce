<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Libraries\ApiKeyService;

final class ApiController extends BaseController
{
    private function isV2(): bool { return str_contains($this->request->getUri()->getPath(),'/api/v2/'); }
    private function notFound() { return $this->response->setStatusCode(404)->setJSON(['error'=>'not_found','message'=>'Data tidak ditemukan.']); }
    private function productV2(array $r): array { return ['id'=>(int)$r['id'],'name'=>$r['nama'],'slug'=>$r['slug'],'description'=>$r['deskripsi'],'price'=>(int)$r['harga'],'discount_price'=>$r['harga_diskon']===null?null:(int)$r['harga_diskon'],'stock'=>(int)$r['stok']]; }
    private function orderV2(array $r): array { return ['id'=>(int)$r['id'],'order_number'=>$r['nomor_pesanan'],'status'=>$r['status'],'total'=>(int)$r['total'],'created_at'=>$r['created_at']]; }
    private function userId(): int { return (int) $this->request->getServer('TOKO_API_USER_ID'); }
    public function products()
    {
        $page = max(1, (int) $this->request->getGet('page'));
        $limit = min(50, max(1, (int) $this->request->getGet('limit') ?: 20));
        $q = trim((string) $this->request->getGet('q'));
        $builder = db_connect()->table('produk')->select('id,nama_id AS nama,slug,deskripsi_id AS deskripsi,harga,harga_diskon,stok')->where('aktif', 1)->where('deleted_at', null);
        if ($q !== '') $builder->groupStart()->like('produk.nama_id', $q)->orLike('produk.deskripsi_id', $q)->groupEnd();
        $total = (clone $builder)->countAllResults(false);
        $rows = $builder->orderBy('nama')->limit($limit, ($page - 1) * $limit)->get()->getResultArray();
        if($this->isV2())return $this->response->setJSON(['api_version'=>'2','items'=>array_map(fn($r)=>$this->productV2($r),$rows),'pagination'=>['page'=>$page,'per_page'=>$limit,'total'=>(int)$total]]);
        return $this->response->setJSON(['data'=>$rows,'meta'=>['page'=>$page,'limit'=>$limit,'total'=>(int)$total,'version'=>'v1']]);
    }
    public function orders()
    {
        $rows = db_connect()->table('pesanan')->select('id,nomor AS nomor_pesanan,status,total,created_at')->where('pengguna_id', $this->userId())->orderBy('id','DESC')->limit(100)->get()->getResultArray();
        if($this->isV2())return $this->response->setJSON(['api_version'=>'2','items'=>array_map(fn($r)=>$this->orderV2($r),$rows)]);
        return $this->response->setJSON(['data'=>$rows,'meta'=>['version'=>'v1']]);
    }
    public function product(int $id)
    {
        $r=db_connect()->table('produk')->select('id,nama_id AS nama,slug,deskripsi_id AS deskripsi,harga,harga_diskon,stok')->where(['id'=>$id,'aktif'=>1,'deleted_at'=>null])->get()->getRowArray();
        if(!$r)return $this->notFound();
        return $this->isV2()?$this->response->setJSON(['api_version'=>'2','item'=>$this->productV2($r)]):$this->response->setJSON(['data'=>$r,'meta'=>['version'=>'v1']]);
    }
    public function order(string $number)
    {
        $db=db_connect();$r=$db->table('pesanan')->select('id,nomor AS nomor_pesanan,status,total,created_at')->where(['nomor'=>$number,'pengguna_id'=>$this->userId()])->get()->getRowArray();
        if(!$r)return $this->notFound();
        $items=$db->table('pesanan_item')->select('produk_id,nama_produk,harga_satuan,jumlah,subtotal')->where('pesanan_id',$r['id'])->get()->getResultArray();
        if($this->isV2())return $this->response->setJSON(['api_version'=>'2','item'=>$this->orderV2($r)+['lines'=>array_map(static fn($i)=>['product_id'=>(int)$i['produk_id'],'name'=>$i['nama_produk'],'unit_price'=>(int)$i['harga_satuan'],'quantity'=>(int)$i['jumlah'],'subtotal'=>(int)$i['subtotal']],$items)]]);
        return $this->response->setJSON(['data'=>$r+['rincian'=>$items],'meta'=>['version'=>'v1']]);
    }
    public function docs()
    {
        $file=ROOTPATH.'docs/api/contract.json';
        if(!is_file($file))return $this->notFound();
        return $this->response->setHeader('Content-Type','application/json; charset=UTF-8')->setBody((string)file_get_contents($file));
    }
    public function createOrder()
    {
        $userId=$this->userId();$data=json_decode((string)$this->request->getBody(),true);if(!is_array($data))return $this->response->setStatusCode(400)->setJSON(['error'=>'invalid_json','message'=>'Isi permintaan harus berupa JSON yang valid.']);
        $required=['name','phone','address','province','city','district','courier','idempotency_key','items'];
        foreach($required as $field)if(!array_key_exists($field,$data))return $this->response->setStatusCode(422)->setJSON(['error'=>'validation_error','field'=>$field]);
        $limits=['name'=>150,'phone'=>30,'address'=>2000,'province'=>100,'city'=>100,'district'=>100,'courier'=>50,'idempotency_key'=>128];
        foreach($limits as $field=>$max){if(!is_string($data[$field])||trim($data[$field])===''||mb_strlen(trim($data[$field]))>$max)return $this->response->setStatusCode(422)->setJSON(['error'=>'validation_error','field'=>$field]);}
        if(mb_strlen(trim($data['idempotency_key']))<8)return $this->response->setStatusCode(422)->setJSON(['error'=>'invalid_idempotency_key']);
        if(!is_array($data['items'])||count($data['items'])<1||count($data['items'])>50)return $this->response->setStatusCode(422)->setJSON(['error'=>'invalid_items']);
        $key=hash('sha256',(string)$data['idempotency_key']);$db=db_connect();
        $courier=$db->table('referensi_kurir')->where(['kode'=>trim((string)$data['courier']),'aktif'=>1])->get()->getRowArray();
        if(!$courier)return $this->response->setStatusCode(422)->setJSON(['error'=>'invalid_courier']);
        $period=$db->table('status_periode')->where(['tahun'=>(int)date('Y'),'bulan'=>(int)date('n'),'dikunci'=>1])->countAllResults();
        if($period)return $this->response->setStatusCode(409)->setJSON(['error'=>'period_locked']);
        $items=[];$seen=[];
        foreach($data['items'] as $item){if(!is_array($item))return $this->response->setStatusCode(422)->setJSON(['error'=>'invalid_item']);$productId=(int)($item['product_id']??0);$qty=(int)($item['quantity']??0);if($productId<1||$qty<1||$qty>99||isset($seen[$productId]))return $this->response->setStatusCode(422)->setJSON(['error'=>'invalid_item']);$seen[$productId]=true;$items[]=['product_id'=>$productId,'quantity'=>$qty];}
        $db->transBegin();
        try{
            $db->query("INSERT IGNORE INTO idempotensi_request(pengguna_id,request_key,operasi,hasil,created_at) VALUES(?,?, 'api.create_order',JSON_OBJECT('pending',true),NOW())",[$userId,$key]);
            if($db->affectedRows()===0){
                $db->transRollback();$existing=$db->table('idempotensi_request')->where(['pengguna_id'=>$userId,'request_key'=>$key])->get()->getRowArray();
                if($existing){$existingResult=json_decode((string)$existing['hasil'],true)?:[];return $this->response->setStatusCode(200)->setJSON(['data'=>$existingResult,'idempotent'=>true]);}
                return $this->response->setStatusCode(409)->setJSON(['error'=>'idempotency_conflict']);
            }
            $products=[];$ids=array_column($items,'product_id');sort($ids);
            foreach($ids as $id){$product=$db->query('SELECT * FROM produk WHERE id=? AND aktif=1 AND deleted_at IS NULL FOR UPDATE',[$id])->getRowArray();if(!$product)throw new \DomainException('Produk tidak tersedia.');$products[$id]=$product;}
            $subtotal=0;foreach($items as $item){$product=$products[$item['product_id']];if((int)$product['stok']<$item['quantity'])throw new \DomainException('Stok produk '.$product['nama_id'].' tidak mencukupi.');$subtotal+=(int)($product['harga_diskon']?:$product['harga'])*$item['quantity'];}
            $now=date('Y-m-d H:i:s');$number='ORD-API-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(5)));
            $db->table('pesanan')->insert(['pengguna_id'=>$userId,'nomor'=>$number,'token'=>hash('sha256',random_bytes(32)),'nama'=>trim((string)$data['name']),'no_wa'=>trim((string)$data['phone']),'alamat'=>trim((string)$data['address']),'provinsi'=>trim((string)$data['province']),'kota'=>trim((string)$data['city']),'kecamatan'=>trim((string)$data['district']),'kode_pos'=>substr((string)($data['postal_code']??''),0,10),'kurir'=>$courier['kode'],'catatan'=>substr((string)($data['note']??''),0,200),'subtotal'=>0,'diskon'=>0,'ongkir'=>0,'total'=>0,'status'=>'menunggu_pembayaran','batas_waktu'=>date('Y-m-d H:i:s',time()+86400),'created_at'=>$now,'updated_at'=>$now]);
            $orderId=(int)$db->insertID();
            foreach($items as $item){$product=$products[$item['product_id']];$price=(int)($product['harga_diskon']?:$product['harga']);$db->table('pesanan_item')->insert(['pesanan_id'=>$orderId,'produk_id'=>$product['id'],'nama_produk'=>$product['nama_id'],'harga_satuan'=>$price,'jumlah'=>$item['quantity'],'subtotal'=>$price*$item['quantity'],'created_at'=>$now,'updated_at'=>$now]);$db->query('CALL sp_reservasi_produk(?,?,?, ?, @api_ok, @api_message, @api_code)',[$orderId,$product['id'],$item['quantity'],$userId]);$reserved=$db->query('SELECT @api_ok AS ok,@api_message AS message,@api_code AS code')->getRowArray();if(!(int)($reserved['ok']??0))throw new \DomainException(\App\Libraries\StockErrorMessage::forCode((string)($reserved['code']??''),(string)($reserved['message']??'')));}
            $db->table('pesanan')->where('id',$orderId)->update(['total'=>$subtotal,'updated_at'=>$now]);
            $db->table('riwayat_status_pesanan')->insert(['pesanan_id'=>$orderId,'dari_status'=>null,'ke_status'=>'menunggu_pembayaran','diubah_oleh'=>$userId,'alasan'=>'Pesanan dibuat melalui API','terjadi_pada'=>$now]);
            $result=['id'=>$orderId,'nomor'=>$number,'status'=>'menunggu_pembayaran','subtotal'=>$subtotal,'total'=>$subtotal,'batas_pembayaran'=>date(DATE_ATOM,time()+86400)];
            $db->table('idempotensi_request')->where(['pengguna_id'=>$userId,'request_key'=>$key])->update(['hasil'=>json_encode($result,JSON_THROW_ON_ERROR)]);
            if($db->transStatus()===false)throw new \RuntimeException('Transaksi database gagal.');$db->transCommit();
            return $this->response->setStatusCode(201)->setJSON($this->isV2()?['api_version'=>'2','order'=>$result,'idempotent'=>false]:['data'=>$result,'idempotent'=>false,'version'=>'v1']);
        }catch(\DomainException $e){$db->transRollback();return $this->response->setStatusCode(409)->setJSON(['error'=>'business_rule','message'=>$e->getMessage()]);}
        catch(\Throwable $e){$db->transRollback();log_message('error','API create order failed: '.$e->getMessage());return $this->response->setStatusCode(500)->setJSON(['error'=>'internal_error']);}
    }

    public function createKey()
    {
        $data = $this->request->getJSON(true) ?? [];
        $name = trim((string) ($data['name'] ?? ''));
        $permissions = $data['permissions'] ?? ['products.read'];
        if (!is_array($permissions) || array_diff($permissions, ['products.read','orders.read','orders.create'])) return $this->response->setStatusCode(422)->setJSON(['error'=>'validation_error']);
        $expiresAt = $data['expires_at'] ?? null;
        if ($expiresAt !== null && (!is_string($expiresAt) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $expiresAt) || strtotime($expiresAt) <= time())) return $this->response->setStatusCode(422)->setJSON(['error'=>'invalid_expiry']);
        try { $issued = (new ApiKeyService())->issue((int) session('user_id'), $name, $permissions, $expiresAt); }
        catch (\Throwable $e) { return $this->response->setStatusCode(422)->setJSON(['error'=>'validation_error','message'=>$e->getMessage()]); }
        return $this->response->setStatusCode(201)->setJSON(['data'=>['id'=>$issued['id'],'token'=>$issued['token'],'warning'=>'Simpan token sekarang; token tidak ditampilkan kembali.']]);
    }
    public function revokeKey(int $id)
    {
        $ok = (new ApiKeyService())->revoke($id, (int) session('user_id'));
        return $this->response->setStatusCode($ok ? 200 : 404)->setJSON(['revoked'=>$ok]);
    }
}
