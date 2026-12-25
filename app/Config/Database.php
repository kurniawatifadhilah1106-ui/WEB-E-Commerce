<?php
namespace Config;
use CodeIgniter\Database\Config;
class Database extends Config
{
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;
    public string $defaultGroup = 'default';
    public array $default = [
        'DSN'=>'','hostname'=>'localhost','username'=>'root','password'=>'','database'=>'toko_ci4','DBDriver'=>'App\\Database\\MySQLiTz','DBPrefix'=>'',
        'pConnect'=>false,'DBDebug'=>true,'charset'=>'utf8mb4','DBCollat'=>'utf8mb4_unicode_ci','swapPre'=>'','encrypt'=>false,'compress'=>false,
        'strictOn'=>true,'failover'=>[],'port'=>3306,'numberNative'=>false,'foundRows'=>false,
        'dateFormat'=>['date'=>'Y-m-d','datetime'=>'Y-m-d H:i:s','time'=>'H:i:s'],
    ];
    public array $reporting = [
        'DSN'=>'','hostname'=>'localhost','username'=>'toko_report','password'=>'','database'=>'toko_ci4','DBDriver'=>'App\\Database\\MySQLiTz','DBPrefix'=>'',
        'pConnect'=>false,'DBDebug'=>true,'charset'=>'utf8mb4','DBCollat'=>'utf8mb4_unicode_ci','swapPre'=>'','encrypt'=>false,'compress'=>false,
        'strictOn'=>true,'failover'=>[],'port'=>3306,'numberNative'=>false,'foundRows'=>false,
        'dateFormat'=>['date'=>'Y-m-d','datetime'=>'Y-m-d H:i:s','time'=>'H:i:s'],
    ];
    public function __construct()
    {
        parent::__construct();
        foreach(['hostname','username','password','database'] as $key)$this->default[$key]=(string)env('database.default.'.$key,$this->default[$key]);
        $this->default['port']=(int)env('database.default.port',$this->default['port']);
        foreach(['hostname','username','password','database'] as $key)$this->reporting[$key]=(string)env('database.reporting.'.$key,$this->reporting[$key]);
        $this->reporting['port']=(int)env('database.reporting.port',$this->reporting['port']);
    }
}
