<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class RestoreDatabase extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:restore-db';protected $description='Memulihkan backup MySQL; memerlukan nama berkas dan frasa konfirmasi RESTORE-TOKO.';
    public function run(array $params)
    {
        if(ENVIRONMENT!=='development'||($params[1]??'')!=='RESTORE-TOKO'){CLI::error('Restore hanya di development dan wajib parameter RESTORE-TOKO.');return;}
        $filename=basename((string)($params[0]??''));if($filename===''||!str_ends_with($filename,'.sql.gz')){CLI::error('Nama backup .sql.gz wajib.');return;}
        $db=db_connect();$row=$db->table('backup_catalog')->where(['nama_berkas'=>$filename,'status'=>'berhasil'])->get()->getRowArray();if(!$row||!is_file($row['lokasi'])||!hash_equals((string)$row['sha256'],hash_file('sha256',$row['lokasi']))){CLI::error('Backup tidak ditemukan atau checksum gagal.');return;}
        $config=config('Database')->default;$option=WRITEPATH.'backups'.DIRECTORY_SEPARATOR.'.restore_'.bin2hex(random_bytes(5)).'.cnf';$optionText="[client]\nhost={$config['hostname']}\nport={$config['port']}\nuser={$config['username']}\npassword=\"".str_replace(['\\','"'],['\\\\','\\"'],(string)$config['password'])."\"\n";file_put_contents($option,$optionText);@chmod($option,0600);
        $binary=(string)(getenv('TOKO_MYSQL')?:'mysql');$command=[$binary,'--defaults-extra-file='.$option,$config['database']];$spec=[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']];$process=@proc_open($command,$spec,$pipes);if(!is_resource($process)){@unlink($option);CLI::error('mysql client tidak dapat dijalankan.');return;}
        $gz=gzopen($row['lokasi'],'rb');while(!gzeof($gz)){$chunk=gzread($gz,1024*1024);if($chunk===false)break;fwrite($pipes[0],$chunk);}gzclose($gz);fclose($pipes[0]);$stdout=stream_get_contents($pipes[1]);fclose($pipes[1]);$stderr=stream_get_contents($pipes[2]);fclose($pipes[2]);$code=proc_close($process);@unlink($option);
        if($code!==0){CLI::error('Restore gagal: '.substr((string)$stderr,0,800));return;}CLI::write('Restore selesai. Jalankan verifikasi aplikasi dan hash audit.','green');
    }
}
