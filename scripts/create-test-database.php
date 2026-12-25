<?php
declare(strict_types=1);
$envFile=is_file(__DIR__.'/../.env')?parse_ini_file(__DIR__.'/../.env',false,INI_SCANNER_RAW):[];
$host=(string)(getenv('database.default.hostname')?:($envFile['database.default.hostname']??'127.0.0.1'));
$user=(string)(getenv('database.default.username')?:($envFile['database.default.username']??'root'));
$pass=(string)(getenv('database.default.password')?:($envFile['database.default.password']??''));
$port=(int)(getenv('database.default.port')?:($envFile['database.default.port']??3306));
if(!extension_loaded('mysqli')){fwrite(STDERR,"Ekstensi mysqli wajib aktif.\n");exit(1);}
$db=new mysqli($host,$user,$pass,'',$port);
if($db->connect_errno){fwrite(STDERR,'Koneksi MySQL gagal: '.$db->connect_error.PHP_EOL);exit(1);}
if(!$db->query("CREATE DATABASE IF NOT EXISTS toko_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")){fwrite(STDERR,'Pembuatan database uji gagal: '.$db->error.PHP_EOL);exit(1);}
echo "Database toko_test siap.\n";
