<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class CollectSlowQueries extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:ambil-slow-query';
    protected $description='Mengambil ringkasan query lambat dari performance_schema MySQL 8.';
    public function run(array $params)
    {
        $db=db_connect();
        try{$rows=$db->query("SELECT DIGEST,DIGEST_TEXT,(SUM_TIMER_WAIT/1000000000) AS duration_ms FROM performance_schema.events_statements_summary_by_digest WHERE DIGEST IS NOT NULL ORDER BY SUM_TIMER_WAIT DESC LIMIT 50")->getResultArray();}
        catch(\Throwable $e){CLI::error('performance_schema tidak dapat dibaca: '.$e->getMessage());return;}
        foreach($rows as $row)$db->table('query_slow_log')->insert(['fingerprint'=>$row['DIGEST'],'durasi_ms'=>round((float)$row['duration_ms'],3),'path'=>substr((string)$row['DIGEST_TEXT'],0,255),'terjadi_pada'=>date('Y-m-d H:i:s')]);
        CLI::write('Ringkasan query dicatat: '.count($rows),'green');
    }
}
