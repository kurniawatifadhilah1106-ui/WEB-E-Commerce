<?php
declare(strict_types=1);
namespace App\Controllers;
class StoreController extends BaseController
{
    public function index()
    {
        $cache=service('cache');$products=$cache->get('store_home_products');
        if($products===null){$products=db_connect()->table('vw_produk_publik')->orderBy('created_at','DESC')->limit(12)->get()->getResultArray();$cache->save('store_home_products',$products,60);}
        return view('store/home',['title'=>'Toko Online','products'=>$products]);
    }
    private const CATALOG_FROM = ' FROM vw_produk_publik p LEFT JOIN kategori_produk k ON k.id=p.kategori_id';
    private const MATCH_EXPR = ' MATCH(p.nama_id,p.nama_en,p.deskripsi_id,p.deskripsi_en) AGAINST (? IN NATURAL LANGUAGE MODE)';
    private const LIKE_EXPR = ' (p.nama_id LIKE ? OR p.deskripsi_id LIKE ?)';

    public function catalog()
    {
        $db=db_connect();$q=trim((string)$this->request->getGet('q'));$page=max(1,(int)$this->request->getGet('page'));$perPage=24;$offset=($page-1)*$perPage;
        $count='SELECT COUNT(*) AS n'.self::CATALOG_FROM;$list='SELECT p.*,k.nama AS kategori'.self::CATALOG_FROM;
        if($q===''){
            $total=(int)$db->query($count)->getRow()->n;
            $products=$db->query($list.' ORDER BY p.nama_id LIMIT ? OFFSET ?',[$perPage,$offset])->getResultArray();
        }elseif(mb_strlen($q)>=3){
            $total=(int)$db->query($count.' WHERE'.self::MATCH_EXPR,[$q])->getRow()->n;
            $products=$db->query($list.' WHERE'.self::MATCH_EXPR.' ORDER BY'.self::MATCH_EXPR.' DESC,p.nama_id LIMIT ? OFFSET ?',[$q,$q,$perPage,$offset])->getResultArray();
        }else{
            $like='%'.str_replace(['\\','%','_'],['\\\\','\\%','\\_'],$q).'%';
            $total=(int)$db->query($count.' WHERE'.self::LIKE_EXPR,[$like,$like])->getRow()->n;
            $products=$db->query($list.' WHERE'.self::LIKE_EXPR.' ORDER BY p.nama_id LIMIT ? OFFSET ?',[$like,$like,$perPage,$offset])->getResultArray();
        }
        $pages=max(1,(int)ceil($total/$perPage));
        return view('store/catalog',['title'=>'Katalog Produk','products'=>$products,'q'=>$q,'page'=>$page,'pages'=>$pages,'total'=>$total]);
    }
    public function detail(string $slug)
    {
        $key='store_product_'.sha1($slug);$product=service('cache')->get($key);
        if($product===null){$product=db_connect()->table('vw_produk_publik')->where('slug',$slug)->get()->getRowArray();if($product)service('cache')->save($key,$product,120);}
        if(!$product)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        return view('store/detail',['title'=>$product['nama_id'],'product'=>$product]);
    }
}
