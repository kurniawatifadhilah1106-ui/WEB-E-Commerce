<?php
declare(strict_types=1);
namespace App\Controllers;
class SecureFileController extends BaseController
{
    public function paymentProof(int $id)
    {
        $db=db_connect();$proof=$db->table('bukti_pembayaran b')->select('b.*,p.pengguna_id')->join('pesanan p','p.id=b.pesanan_id')->where('b.id',$id)->get()->getRowArray();
        if(!$proof)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $isOwner=(int)$proof['pengguna_id']===(int)session('user_id');$isAdmin=$this->isStaff();
        if(!$isOwner&&!$isAdmin)return $this->response->setStatusCode(403)->setBody('403 - Tidak boleh mengakses bukti pembayaran ini.');
        $name=basename((string)$proof['berkas']);$path=WRITEPATH.'uploads/private/payments'.DIRECTORY_SEPARATOR.$name;if(!is_file($path))throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        return $this->response->download($path,null)->setFileName($name);
    }

    public function returnEvidence(int $id)
    {
        $db=db_connect();$file=$db->table('lampiran_retur l')->select('l.*,r.pesanan_id,p.pengguna_id')->join('permintaan_retur r','r.id=l.retur_id')->join('pesanan p','p.id=r.pesanan_id')->where('l.id',$id)->get()->getRowArray();
        if(!$file)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $isOwner=(int)$file['pengguna_id']===(int)session('user_id');$isAdmin=$this->isStaff();if(!$isOwner&&!$isAdmin)return $this->response->setStatusCode(403)->setBody('403 - Tidak boleh mengakses bukti retur ini.');
        $name=basename((string)$file['berkas']);$path=WRITEPATH.'uploads/private/returns'.DIRECTORY_SEPARATOR.$name;if(!is_file($path))throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();return $this->response->download($path,null)->setFileName($name);
    }

    public function unboxingVideo(int $id)
    {
        $db=db_connect();$video=$db->table('video_unboxing')->where('id',$id)->where('hapus_setelah >',date('Y-m-d H:i:s'))->get()->getRowArray();if(!$video)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $isOwner=(int)$video['pengguna_id']===(int)session('user_id');$isAdmin=$this->isStaff();if(!$isOwner&&!$isAdmin)return $this->response->setStatusCode(403)->setBody('403 - Tidak boleh mengakses video ini.');
        $name=basename((string)$video['berkas']);$path=WRITEPATH.'uploads/private/unboxing'.DIRECTORY_SEPARATOR.$name;if(!is_file($path))throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();return $this->response->download($path,null)->setFileName($name);
    }

    public function refundProof(int $id)
    {
        $ledger=db_connect()->table('refund_ledger')->where('id',$id)->where('status','dibayar')->get()->getRowArray();if(!$ledger)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $order=db_connect()->table('pesanan')->where('id',$ledger['pesanan_id'])->get()->getRowArray();$isOwner=$order&&(int)$order['pengguna_id']===(int)session('user_id');$isAdmin=$this->isStaff();if(!$isOwner&&!$isAdmin)return $this->response->setStatusCode(403)->setBody('403 - Tidak boleh mengakses bukti refund ini.');
        $name=basename((string)$ledger['bukti_transfer']);$path=WRITEPATH.'uploads/private/refunds'.DIRECTORY_SEPARATOR.$name;if(!is_file($path))throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();return $this->response->download($path,null)->setFileName($name);
    }
    /** Petugas = pemilik izin pesanan.view (RBAC), bukan sekadar string peran di sesi. */
    private function isStaff(): bool
    {
        helper('authz');
        return can('pesanan.view');
    }
}
