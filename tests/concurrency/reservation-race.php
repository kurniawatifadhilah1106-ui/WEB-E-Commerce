<?php
declare(strict_types=1);
$root=dirname(__DIR__,2);$envFile=is_file($root.'/.env')?parse_ini_file($root.'/.env',false,INI_SCANNER_RAW):[];
$host=(string)(getenv('database.default.hostname')?:($envFile['database.default.hostname']??'127.0.0.1'));
$user=(string)(getenv('database.default.username')?:($envFile['database.default.username']??'root'));
$pass=(string)(getenv('database.default.password')?:($envFile['database.default.password']??''));
$port=(int)(getenv('database.default.port')?:($envFile['database.default.port']??3306));
if(!extension_loaded('mysqli')){fwrite(STDERR,"mysqli wajib aktif.\n");exit(2);}
$db=new mysqli($host,$user,$pass,'toko_test',$port);
if($db->connect_errno){fwrite(STDERR,$db->connect_error);exit(2);}
$suffix=bin2hex(random_bytes(5));$slug='race-'.$suffix;$now=date('Y-m-d H:i:s');
$db->begin_transaction();
try{
    $stmt=$db->prepare('INSERT INTO produk(slug,nama_id,harga,stok,aktif,created_at,updated_at) VALUES(?,?,1000,1,1,?,?)');$name='Produk Uji Konkurensi';$stmt->bind_param('ssss',$slug,$name,$now,$now);$stmt->execute();$productId=(int)$db->insert_id;$stmt->close();
    $orderIds=[];
    for($i=1;$i<=2;$i++){$number='RACE-'.$suffix.'-'.$i;$token=hash('sha256',$number);$stmt=$db->prepare('INSERT INTO pesanan(nomor,token,nama,no_wa,alamat,provinsi,kota,kecamatan,kurir,subtotal,diskon,ongkir,total,status,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,0,0,0,0,?,?,?)');$buyer='Pembeli Uji';$phone='080000000000';$address='Alamat uji';$province='Lampung';$city='Bandar Lampung';$district='Kedaton';$courier='TEST';$status='menunggu_pembayaran';$stmt->bind_param('ssssssssssss',$number,$token,$buyer,$phone,$address,$province,$city,$district,$courier,$status,$now,$now);$stmt->execute();$orderIds[]=(int)$db->insert_id;$stmt->close();}
    $db->commit();
}catch(Throwable $e){$db->rollback();fwrite(STDERR,$e->getMessage());exit(1);}
$workers=[];
foreach($orderIds as $orderId){$cmd=[PHP_BINARY,__DIR__.'/reservation-worker.php',(string)$orderId,(string)$productId];$spec=[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']];$proc=proc_open($cmd,$spec,$pipes);if(!is_resource($proc)){fwrite(STDERR,"Worker gagal dimulai.\n");exit(1);}fclose($pipes[0]);$workers[]=[$proc,$pipes];}
$results=[];
foreach($workers as [$proc,$pipes]){$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($proc);$results[]=['out'=>$out,'err'=>$err,'code'=>$code];}
$success=count(array_filter($results,static fn($r)=>str_contains($r['out'],'SUCCESS')));
$rejected=count(array_filter($results,static fn($r)=>str_contains($r['out'],'REJECTED')));
// Cleanup test-only rows and restore database state.
$db->begin_transaction();
$db->query('DELETE FROM reservasi_stok WHERE pesanan_id IN ('.(int)$orderIds[0].','.(int)$orderIds[1].')');
$db->query('DELETE FROM mutasi_stok WHERE produk_id='.(int)$productId);
$db->query('DELETE FROM pesanan WHERE id IN ('.(int)$orderIds[0].','.(int)$orderIds[1].')');
$db->query('DELETE FROM produk WHERE id='.(int)$productId);
$db->commit();$db->close();
echo "Hasil uji konkurensi: sukses={$success}, ditolak={$rejected}.\n";
if($success!==1||$rejected!==1){fwrite(STDERR,"GAGAL: stok terakhir harus hanya terreservasi satu kali.\n");exit(1);}
echo "LULUS: stok terakhir tidak terjual dua kali.\n";
