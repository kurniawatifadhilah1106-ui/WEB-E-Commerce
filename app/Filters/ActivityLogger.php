<?php
declare(strict_types=1);
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
class ActivityLogger implements FilterInterface
{
    public function before(RequestInterface $request,$arguments=null)
    {
        try{db_connect()->query('SET @toko_actor_id = ?',[(int)session('user_id')?:null]);}catch(\Throwable $e){log_message('error','Tidak dapat menetapkan audit actor: '.$e->getMessage());}
    }
    public function after(RequestInterface $request,ResponseInterface $response,$arguments=null)
    {
        try{
            $path=$request->getUri()->getPath();
            foreach(['reset-sandi','tautan-masuk','verifikasi-email'] as $sensitive){if(str_starts_with($path,$sensitive.'/')){$path=$sensitive.'/[redacted]';break;}}
            if(str_starts_with($path,'oauth/google/callback'))$path='oauth/google/callback';
            $db=db_connect();$db->table('aktivitas_pengguna')->insert(['pengguna_id'=>session('user_id')?:null,'metode'=>$request->getMethod(),'path'=>substr($path,0,255),'status_http'=>$response->getStatusCode(),'ip_address'=>$request->getIPAddress(),'user_agent'=>substr((string)$request->getUserAgent(),0,255),'created_at'=>date('Y-m-d H:i:s')]);
            if($response->getStatusCode()>=500)$db->table('log_aplikasi')->insert(['tingkat'=>'error','pesan'=>'HTTP '.$response->getStatusCode().' '.$path,'konteks'=>json_encode(['user_id'=>session('user_id'),'ip'=>$request->getIPAddress()]),'created_at'=>date('Y-m-d H:i:s')]);
        }catch(\Throwable $e){log_message('error','Pencatatan aktivitas gagal: '.$e->getMessage());}
    }
}
