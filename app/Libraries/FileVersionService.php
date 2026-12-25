<?php
declare(strict_types=1);
namespace App\Libraries;

/** Owner-scoped file version history with a configurable aggregate quota. */
final class FileVersionService
{
    public function saveNewVersion(int $fileId,int $userId,string $newAbsolutePath,int $maxBytes=104857600): int
    {
        if($fileId<1||$userId<1||!is_file($newAbsolutePath))throw new \InvalidArgumentException('Berkas atau pemilik tidak valid.');
        $db=db_connect();$db->transBegin();
        $file=$db->query('SELECT * FROM berkas_pengguna WHERE id=? AND pengguna_id=? FOR UPDATE',[$fileId,$userId])->getRowArray();
        if(!$file){$db->transRollback();throw new \DomainException('Berkas bukan milik pengguna aktif.');}
        $used=(int)$db->table('berkas_pengguna')->selectSum('ukuran','total')->where('pengguna_id',$userId)->get()->getRowArray()['total'];
        $used+=(int)$db->table('versi_berkas_pengguna v')->selectSum('v.ukuran','total')->join('berkas_pengguna b','b.id=v.berkas_id')->where('b.pengguna_id',$userId)->get()->getRowArray()['total'];
        $newSize=(int)filesize($newAbsolutePath);
        if($used+$newSize>$maxBytes){$db->transRollback();throw new \DomainException('Kuota berkas pengguna terlampaui.');}
        $oldPath=WRITEPATH.'uploads/private/'.basename((string)$file['path_acak']);
        if(is_file($oldPath))$db->table('versi_berkas_pengguna')->insert([
            'berkas_id'=>$fileId,'versi'=>(int)$file['versi'],'path_acak'=>$file['path_acak'],'sha256'=>hash_file('sha256',$oldPath),
            'ukuran'=>(int)$file['ukuran'],'dibuat_oleh'=>$userId,'created_at'=>date('Y-m-d H:i:s'),
        ]);
        $newName=bin2hex(random_bytes(24));$destination=WRITEPATH.'uploads/private/'.$newName;
        if(!copy($newAbsolutePath,$destination)){$db->transRollback();throw new \RuntimeException('Berkas versi baru gagal disalin.');}
        $db->table('berkas_pengguna')->where('id',$fileId)->update(['path_acak'=>$newName,'ukuran'=>$newSize,'versi'=>(int)$file['versi']+1,'created_at'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();@unlink($destination);throw new \RuntimeException('Penyimpanan versi berkas gagal.');}
        $db->transCommit();return (int)$file['versi']+1;
    }

    public function restoreVersion(int $fileId,int $version,int $userId,int $maxBytes=104857600): bool
    {
        if($fileId<1||$version<1||$userId<1)throw new \InvalidArgumentException('Versi berkas tidak valid.');
        $db=db_connect();$db->transBegin();
        $file=$db->query('SELECT * FROM berkas_pengguna WHERE id=? AND pengguna_id=? FOR UPDATE',[$fileId,$userId])->getRowArray();
        $old=$db->table('versi_berkas_pengguna')->where(['berkas_id'=>$fileId,'versi'=>$version])->get()->getRowArray();
        if(!$file||!$old){$db->transRollback();return false;}
        $oldPath=WRITEPATH.'uploads/private/'.basename((string)$old['path_acak']);
        if(!is_file($oldPath)||!hash_equals((string)$old['sha256'],hash_file('sha256',$oldPath))){$db->transRollback();throw new \RuntimeException('Versi lama hilang atau checksum tidak cocok.');}
        $usedRow=$db->table('berkas_pengguna')->selectSum('ukuran','total')->where('pengguna_id',$userId)->get()->getRowArray();
        $historyRow=$db->table('versi_berkas_pengguna v')->selectSum('v.ukuran','total')->join('berkas_pengguna b','b.id=v.berkas_id')->where('b.pengguna_id',$userId)->get()->getRowArray();
        $used=(int)($usedRow['total']??0)+(int)($historyRow['total']??0);
        if($used+(int)$old['ukuran']>$maxBytes){$db->transRollback();throw new \DomainException('Pemulihan versi akan melampaui kuota penyimpanan.');}
        $currentPath=WRITEPATH.'uploads/private/'.basename((string)$file['path_acak']);
        if(is_file($currentPath))$db->table('versi_berkas_pengguna')->insert([
            'berkas_id'=>$fileId,'versi'=>(int)$file['versi'],'path_acak'=>$file['path_acak'],'sha256'=>hash_file('sha256',$currentPath),
            'ukuran'=>(int)$file['ukuran'],'dibuat_oleh'=>$userId,'created_at'=>date('Y-m-d H:i:s'),
        ]);
        $newName=bin2hex(random_bytes(24));$destination=WRITEPATH.'uploads/private/'.$newName;
        if(!copy($oldPath,$destination)){$db->transRollback();throw new \RuntimeException('Pemulihan versi berkas gagal disalin.');}
        $db->table('berkas_pengguna')->where('id',$fileId)->update(['path_acak'=>$newName,'ukuran'=>(int)$old['ukuran'],'versi'=>(int)$file['versi']+1,'created_at'=>date('Y-m-d H:i:s')]);
        if($db->transStatus()===false){$db->transRollback();@unlink($destination);throw new \RuntimeException('Pemulihan versi berkas gagal.');}
        $db->transCommit();return true;
    }

    public function history(int $fileId,int $userId): array
    {
        return db_connect()->table('versi_berkas_pengguna v')->join('berkas_pengguna b','b.id=v.berkas_id')
            ->select('v.versi,v.sha256,v.ukuran,v.created_at')->where(['v.berkas_id'=>$fileId,'b.pengguna_id'=>$userId])->orderBy('v.versi','DESC')->get()->getResultArray();
    }
}
