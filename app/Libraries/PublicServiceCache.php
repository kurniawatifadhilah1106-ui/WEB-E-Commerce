<?php
declare(strict_types=1);
namespace App\Libraries;

/** Resilient HTTPS-only adapter for public data services with bounded cache and fallback. */
final class PublicServiceCache
{
    public function getJson(string $url,string $cacheKey,int $ttl=900): array
    {
        $allowHttp=filter_var(env('toko.publicServiceAllowHttp',false),FILTER_VALIDATE_BOOLEAN)&&str_starts_with(strtolower($url),'http://');
        if((!str_starts_with(strtolower($url),'https://')&&!$allowHttp)||filter_var($url,FILTER_VALIDATE_URL)===false)throw new \InvalidArgumentException('Layanan publik harus memakai URL HTTPS yang valid.');
        $ttl=max(30,min(86400,$ttl));$cache=service('cache');$cached=$cache->get($cacheKey);
        if(is_array($cached))return ['data'=>$cached,'cached'=>true,'stale'=>false];
        try{
            $response=service('curlrequest',['timeout'=>5,'connect_timeout'=>3,'http_errors'=>false])->get($url,['headers'=>['Accept'=>'application/json']]);
            if($response->getStatusCode()<200||$response->getStatusCode()>=300)throw new \RuntimeException('Layanan eksternal mengembalikan HTTP '.$response->getStatusCode());
            $data=json_decode((string)$response->getBody(),true,512,JSON_THROW_ON_ERROR);
            if(!is_array($data))throw new \RuntimeException('Respons layanan eksternal bukan objek JSON.');
            $cache->save($cacheKey,$data,$ttl);$cache->save($cacheKey.'_stale',$data,7*86400);
            return ['data'=>$data,'cached'=>false,'stale'=>false];
        }catch(\Throwable $e){
            log_message('warning','Public service unavailable: '.$e->getMessage());
            $stale=$cache->get($cacheKey.'_stale');
            return ['data'=>is_array($stale)?$stale:[],'cached'=>false,'stale'=>is_array($stale),'unavailable'=>true];
        }
    }
}
