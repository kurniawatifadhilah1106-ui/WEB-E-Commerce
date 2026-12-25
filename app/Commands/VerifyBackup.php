<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class VerifyBackup extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:verifikasi-backup';protected $description='Memeriksa integritas gzip dan checksum backup terbaru.';
    public function run(array $params)
    {
        $row=db_connect()->table('backup_catalog')->where('status','berhasil')->orderBy('id','DESC')->get()->getRowArray();if(!$row||!is_file($row['lokasi'])){CLI::error('Backup tidak ditemukan.');return;}
        $hash=hash_file('sha256',$row['lokasi']);if(!hash_equals((string)$row['sha256'],$hash)){CLI::error('Checksum backup tidak cocok.');return;}
        $gz=@gzopen($row['lokasi'],'rb');if(!$gz){CLI::error('Berkas gzip tidak valid.');return;}$bytes=0;while(!gzeof($gz)){$chunk=gzread($gz,1024*1024);if($chunk===false){gzclose($gz);CLI::error('Gzip rusak.');return;}$bytes+=strlen($chunk);}gzclose($gz);
        CLI::write('Backup valid. Ukuran SQL terurai: '.$bytes.' byte; SHA-256 cocok.','green');
    }
}
