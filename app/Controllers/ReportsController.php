<?php
declare(strict_types=1);
namespace App\Controllers;
use CodeIgniter\HTTP\RedirectResponse;
class ReportsController extends BaseController
{
    private const SORTS = ['qty' => 'qty', 'omzet' => 'revenue', 'nama' => 'nama_produk'];

    /** Parameter laporan. Nilai di luar daftar putih membuat laporan ditolak (tidak pernah masuk ke SQL). */
    private function filters(): array
    {
        $from=(string)$this->request->getGet('dari');$to=(string)$this->request->getGet('sampai');
        $validFrom=\DateTimeImmutable::createFromFormat('!Y-m-d',$from);$validTo=\DateTimeImmutable::createFromFormat('!Y-m-d',$to);
        if(!$validFrom||$validFrom->format('Y-m-d')!==$from)$from=date('Y-m-01');
        if(!$validTo||$validTo->format('Y-m-d')!==$to)$to=date('Y-m-d');
        if($from>$to){[$from,$to]=[$to,$from];}
        $category=(int)$this->request->getGet('kategori_id');
        $sort=(string)($this->request->getGet('urut')?:'qty');$dir=strtolower((string)($this->request->getGet('arah')?:'desc'));$status=(string)($this->request->getGet('status')?:'selesai');
        $bad=[];
        if(!isset(self::SORTS[$sort]))$bad[]='urut';
        if(!in_array($dir,['asc','desc'],true))$bad[]='arah';
        $validStatus=array_column(db_connect()->table('referensi_status_pesanan')->select('kode')->get()->getResultArray(),'kode');
        if(!in_array($status,$validStatus,true))$bad[]='status';
        return ['from'=>$from,'to'=>$to,'category'=>$category>0?$category:null,'sort'=>$sort,'dir'=>$dir,'status'=>$status,'bad'=>$bad];
    }
    private function canSeeMoney(): bool
    {
        helper('authz');
        return can('laporan.keuangan');
    }
    private function reportData(): array
    {
        $f=$this->filters();$db=db_connect('reporting');$start=$f['from'].' 00:00:00';$end=$f['to'].' 23:59:59';$money=$this->canSeeMoney();$status=$f['status'];
        $base=$db->table('pesanan')->where('status',$status)->where('created_at >=',$start)->where('created_at <=',$end);
        $stats=['orders'=>(clone $base)->countAllResults(),'revenue'=>(clone $base)->selectSum('total','sum')->get()->getRowArray()['sum']??0];
        $stats['average']=$stats['orders']?round((float)$stats['revenue']/$stats['orders'],2):0;
        $q=$db->table('pesanan_item pi')->select('pi.produk_id,pi.nama_produk,SUM(pi.jumlah) AS qty,SUM(pi.subtotal) AS revenue')->join('pesanan p','p.id=pi.pesanan_id')->where('p.status',$status)->where('p.created_at >=',$start)->where('p.created_at <=',$end)->groupBy('pi.produk_id,pi.nama_produk');
        if($f['category'])$q->join('produk pr','pr.id=pi.produk_id')->where('pr.kategori_id',$f['category']);
        $sortColumn=self::SORTS[$f['sort']];if(!$money&&$sortColumn==='revenue')$sortColumn='qty';
        $topProducts=$q->orderBy($sortColumn,$f['dir']==='asc'?'ASC':'DESC')->orderBy('pi.nama_produk','ASC')->limit(50)->get()->getResultArray();
        $rank=0;$prev=null;$pos=0;foreach($topProducts as &$row){$pos++;$metric=$sortColumn==='nama_produk'?$pos:$row[$sortColumn];if($metric!==$prev){$rank=$pos;$prev=$metric;}$row['peringkat']=$rank;}unset($row);
        $cat=$db->table('pesanan_item pi')->select("COALESCE(kp.nama,'Tanpa kategori') AS kategori,SUM(pi.jumlah) AS qty,SUM(pi.subtotal) AS revenue,COUNT(DISTINCT pi.pesanan_id) AS orders")->join('pesanan p','p.id=pi.pesanan_id')->join('produk pr','pr.id=pi.produk_id','left')->join('kategori_produk kp','kp.id=pr.kategori_id','left')->where('p.status',$status)->where('p.created_at >=',$start)->where('p.created_at <=',$end);
        if($f['category'])$cat->where('pr.kategori_id',$f['category']);
        $categoryRows=$cat->groupBy('kp.id,kp.nama')->orderBy('revenue','DESC')->get()->getResultArray();
        $orderList=$db->table('pesanan p')->select('p.nomor,u.nama AS pemilik,p.total,p.created_at')->join('pengguna u','u.id=p.pengguna_id','left')->where('p.status',$status)->where('p.created_at >=',$start)->where('p.created_at <=',$end)->orderBy('p.created_at','DESC')->orderBy('p.id','DESC')->limit(50)->get()->getResultArray();
        // Tabel silang kategori x bulan: kolom dibentuk dari data, tanpa mengubah struktur tabel.
        $pivotRows=$db->query("SELECT COALESCE(kp.nama,'Tanpa kategori') AS kategori,DATE_FORMAT(p.created_at,'%Y-%m') AS periode,SUM(pi.jumlah) AS qty,SUM(pi.subtotal) AS revenue FROM pesanan_item pi JOIN pesanan p ON p.id=pi.pesanan_id LEFT JOIN produk pr ON pr.id=pi.produk_id LEFT JOIN kategori_produk kp ON kp.id=pr.kategori_id WHERE p.status=? AND p.created_at BETWEEN ? AND ? GROUP BY kp.id,kp.nama,DATE_FORMAT(p.created_at,'%Y-%m')",[$status,$start,$end])->getResultArray();
        $periods=[];$matrix=[];foreach($pivotRows as $r){$periods[$r['periode']]=true;$matrix[$r['kategori']][$r['periode']]=$money?(float)$r['revenue']:(int)$r['qty'];}
        ksort($periods);ksort($matrix);$periods=array_keys($periods);
        $monthly=$db->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS periode,COUNT(*) AS orders,SUM(total) AS revenue FROM pesanan WHERE status=? AND created_at BETWEEN ? AND ? GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY periode",[$status,$start,$end])->getResultArray();
        $days=(int)((strtotime($f['to'])-strtotime($f['from']))/86400)+1;$previousEnd=date('Y-m-d',strtotime($f['from'].' -1 day'));$previousStart=date('Y-m-d',strtotime($previousEnd.' -'.($days-1).' days'));
        $prev=$db->table('pesanan')->select('COUNT(*) AS n,COALESCE(SUM(total),0) AS sum')->where('status',$status)->where('created_at >=',$previousStart.' 00:00:00')->where('created_at <=',$previousEnd.' 23:59:59')->get()->getRowArray();
        $stats['previous_orders']=(int)($prev['n']??0);$stats['previous_revenue']=(float)($prev['sum']??0);
        $stats['revenue_diff']=(float)$stats['revenue']-$stats['previous_revenue'];$stats['orders_diff']=$stats['orders']-$stats['previous_orders'];
        $stats['revenue_change']=$stats['previous_revenue']>0?round($stats['revenue_diff']/$stats['previous_revenue']*100,2):null;
        $stats['orders_change']=$stats['previous_orders']>0?round($stats['orders_diff']/$stats['previous_orders']*100,2):null;
        $lastMonths=$db->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS periode,SUM(total) AS revenue FROM pesanan WHERE status=? AND created_at>=DATE_SUB(CURDATE(),INTERVAL 3 MONTH) GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY periode",[$status])->getResultArray();$forecast=count($lastMonths)?round(array_sum(array_map(static fn($r)=>(float)$r['revenue'],$lastMonths))/count($lastMonths),2):0;
        $categories=$db->table('kategori_produk')->select('id,nama')->where('deleted_at',null)->orderBy('nama')->get()->getResultArray();
        $favorites=db_connect()->table('laporan_favorit')->where('pengguna_id',session('user_id'))->orderBy('created_at','DESC')->get()->getResultArray();
        $statuses=array_column($db->table('referensi_status_pesanan')->select('kode')->orderBy('urutan')->get()->getResultArray(),'kode');
        return ['filters'=>$f,'stats'=>$stats,'topProducts'=>$topProducts,'categoryRows'=>$categoryRows,'orderList'=>$orderList,'monthly'=>$monthly,'periods'=>$periods,'matrix'=>$matrix,'forecast'=>$forecast,'categories'=>$categories,'favorites'=>$favorites,'previousStart'=>$previousStart,'previousEnd'=>$previousEnd,'money'=>$money,'statuses'=>$statuses];
    }
    private function rejectBadParams()
    {
        $bad=$this->filters()['bad'];
        return $bad?redirect()->to('/admin/laporan/ringkasan')->with('error','Parameter laporan tidak valid ('.implode(', ',$bad).'); nilai yang diizinkan dibatasi daftar.'):null;
    }
    public function index()
    {
        if($r=$this->rejectBadParams())return $r;
        return view('admin/reports',['title'=>'Laporan dan Analitik']+$this->reportData());
    }
    public function export()
    {
        if($r=$this->rejectBadParams())return $r;
        $this->logExport('report_exported');
        $data=$this->reportData();$money=$data['money'];$fp=fopen('php://temp','r+');
        fputcsv($fp,$money?['Jenis','Nama','Jumlah','Omzet']:['Jenis','Nama','Jumlah']);
        foreach($data['topProducts'] as $r)fputcsv($fp,$money?['Produk',$r['nama_produk'],$r['qty'],$r['revenue']]:['Produk',$r['nama_produk'],$r['qty']]);
        foreach($data['categoryRows'] as $r)fputcsv($fp,$money?['Kategori',$r['kategori'],$r['qty'],$r['revenue']]:['Kategori',$r['kategori'],$r['qty']]);
        rewind($fp);$csv=stream_get_contents($fp);fclose($fp);
        return $this->response->setHeader('Content-Type','text/csv; charset=UTF-8')->setHeader('Content-Disposition','attachment; filename="laporan-toko.csv"')->setBody("\xEF\xBB\xBF".$csv);
    }
    public function printReport()
    {
        if($r=$this->rejectBadParams())return $r;
        return view('admin/print_report',['title'=>'Cetak Laporan']+$this->reportData());
    }
    public function saveFavorite(): RedirectResponse
    {
        $name=trim((string)$this->request->getPost('nama'));if(mb_strlen($name)<2||mb_strlen($name)>150)return redirect()->back()->with('error','Nama favorit harus 2–150 karakter.');
        db_connect()->table('laporan_favorit')->insert(['pengguna_id'=>session('user_id'),'nama'=>$name,'parameter'=>json_encode($this->filters()),'created_at'=>date('Y-m-d H:i:s')]);return redirect()->back()->with('success','Laporan disimpan ke favorit.');
    }
    public function deleteFavorite(int $id): RedirectResponse
    {
        db_connect()->table('laporan_favorit')->where(['id'=>$id,'pengguna_id'=>session('user_id')])->delete();return redirect()->back()->with('success','Favorit dihapus.');
    }
    public function scheduleEmail(): RedirectResponse
    {
        $email=trim((string)$this->request->getPost('email'));$frequency=(string)$this->request->getPost('frekuensi');if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!in_array($frequency,['harian','mingguan','bulanan'],true))return redirect()->back()->with('error','Email atau frekuensi tidak valid.');
        $next=match($frequency){'harian'=>date('Y-m-d H:i:s',strtotime('+1 day')),'mingguan'=>date('Y-m-d H:i:s',strtotime('+1 week')),default=>date('Y-m-d H:i:s',strtotime('+1 month'))};
        db_connect()->table('laporan_terjadwal')->insert(['pengguna_id'=>session('user_id'),'jenis'=>'ringkasan_penjualan','frekuensi'=>$frequency,'penerima_email'=>$email,'aktif'=>1,'berikutnya'=>$next,'created_at'=>date('Y-m-d H:i:s')]);return redirect()->back()->with('success','Laporan terjadwal dibuat.');
    }
}
