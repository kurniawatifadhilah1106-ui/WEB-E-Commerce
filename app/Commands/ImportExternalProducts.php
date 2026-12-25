<?php
declare(strict_types=1);
namespace App\Commands;
use App\Libraries\ExternalProductImporter;
use App\Libraries\PublicServiceCache;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class ImportExternalProducts extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:impor-produk-eksternal';
    protected $description='Mengimpor feed produk HTTPS secara idempotent.';
    public function run(array $params)
    {
        $url=(string)(getenv('TOKO_PRODUCT_FEED_URL')?:'');
        if($url===''){CLI::error('TOKO_PRODUCT_FEED_URL belum diatur.');return;}
        $result=(new PublicServiceCache())->getJson($url,'external_product_feed',300);
        $records=$result['data']['products']??null;
        if(!is_array($records)){CLI::error('Feed tidak tersedia atau format products tidak valid.');return;}
        $summary=(new ExternalProductImporter())->import($records,'catalog_feed');
        CLI::write('Dibuat: '.$summary['created'].'; diperbarui: '.$summary['updated'].'; dilewati: '.$summary['skipped'],'green');
        foreach(array_slice($summary['errors'],0,10) as $error)CLI::write($error,'yellow');
    }
}
