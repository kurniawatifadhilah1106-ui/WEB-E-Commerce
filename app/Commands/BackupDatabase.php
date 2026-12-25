<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class BackupDatabase extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:backup-db';protected $description='Membuat backup MySQL terkompresi dan mencatat checksum SHA-256.';
    public function run(array $params)
    {
        $config=config('Database')->default;$database=$config['database'];$dir=WRITEPATH.'backups';if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir)){CLI::error('Folder backup tidak dapat dibuat.');return;}
        $stamp=date('Ymd_His');$temp=$dir.DIRECTORY_SEPARATOR.'toko_'.$stamp.'.sql';$target=$temp.'.gz';$option=$dir.DIRECTORY_SEPARATOR.'.mysql_'.$stamp.'.cnf';
        $optionText="[client]\nhost={$config['hostname']}\nport={$config['port']}\nuser={$config['username']}\npassword=\"".str_replace(['\\','"'],['\\\\','\\"'],(string)$config['password'])."\"\n";file_put_contents($option,$optionText);@chmod($option,0600);
        $binary=(string)(getenv('TOKO_MYSQLDUMP')?:'mysqldump');$command=[$binary,'--defaults-extra-file='.$option,'--single-transaction','--routines','--triggers','--events','--hex-blob',$database];$spec=[0=>['pipe','r'],1=>['file',$temp,'w'],2=>['pipe','w']];$process=@proc_open($command,$spec,$pipes);
        if(!is_resource($process)){@unlink($option);CLI::error('mysqldump tidak dapat dijalankan. Atur TOKO_MYSQLDUMP.');return;}
        fclose($pipes[0]);$stderr=stream_get_contents($pipes[2]);fclose($pipes[2]);$code=proc_close($process);@unlink($option);
        if($code!==0||!is_file($temp)||filesize($temp)<100){@unlink($temp);CLI::error('Backup gagal: '.substr((string)$stderr,0,500));db_connect()->table('backup_catalog')->insert(['nama_berkas'=>basename($target),'lokasi'=>$target,'sha256'=>str_repeat('0',64),'ukuran'=>0,'status'=>'gagal','dibuat_pada'=>date('Y-m-d H:i:s')]);return;}
        $in=fopen($temp,'rb');$out=gzopen($target,'wb9');while(!feof($in)){ $chunk=fread($in,1024*1024);if($chunk!==false&&$chunk!=='')gzwrite($out,$chunk);}fclose($in);gzclose($out);@unlink($temp);
        $hash=hash_file('sha256',$target);$size=filesize($target);db_connect()->table('backup_catalog')->insert(['nama_berkas'=>basename($target),'lokasi'=>$target,'sha256'=>$hash,'ukuran'=>$size,'status'=>'berhasil','dibuat_pada'=>date('Y-m-d H:i:s')]);
        foreach(glob($dir.DIRECTORY_SEPARATOR.'toko_*.sql.gz')?:[] as $old){if(filemtime($old)<time()-30*86400)@unlink($old);}
        CLI::write('Backup berhasil: '.$target,'green');CLI::write('SHA-256: '.$hash);
    }
}
