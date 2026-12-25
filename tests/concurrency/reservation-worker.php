<?php
declare(strict_types=1);
$envFile=is_file(dirname(__DIR__,2).'/.env')?parse_ini_file(dirname(__DIR__,2).'/.env',false,INI_SCANNER_RAW):[];
$host=(string)(getenv('database.default.hostname')?:($envFile['database.default.hostname']??'127.0.0.1'));
$user=(string)(getenv('database.default.username')?:($envFile['database.default.username']??'root'));
$pass=(string)(getenv('database.default.password')?:($envFile['database.default.password']??''));
$port=(int)(getenv('database.default.port')?:($envFile['database.default.port']??3306));
$orderId=(int)($argv[1]??0);$productId=(int)($argv[2]??0);
$db=new mysqli($host,$user,$pass,'toko_test',$port);
if($db->connect_errno){fwrite(STDERR,$db->connect_error);exit(2);}
$db->begin_transaction();
try{
    $stmt=$db->prepare('CALL sp_reservasi_produk(?,?,1,NULL,@ok,@message,@code)');$stmt->bind_param('ii',$orderId,$productId);$stmt->execute();$stmt->close();
    $row=$db->query('SELECT @ok AS ok,@message AS message')->fetch_assoc();
    if((int)$row['ok']===1){$db->commit();echo "SUCCESS\n";}else{$db->rollback();echo "REJECTED: ".$row['message']."\n";}
}catch(Throwable $e){$db->rollback();fwrite(STDERR,$e->getMessage());exit(1);}
$db->close();
