<?php
declare(strict_types=1);
namespace App\Libraries;

final class DataMasker
{
    public static function email(string $value): string
    {
        if(!str_contains($value,'@'))return '***';[$name,$domain]=explode('@',$value,2);
        return (substr($name,0,1)?:'*').str_repeat('*',max(2,strlen($name)-1)).'@'.$domain;
    }
    public static function phone(string $value): string
    {
        $digits=preg_replace('/\D+/','',$value)??'';if(strlen($digits)<5)return '***';
        return str_repeat('*',max(0,strlen($digits)-4)).substr($digits,-4);
    }
    public static function identifier(string $value): string
    {
        $clean=trim($value);if(strlen($clean)<=4)return str_repeat('*',strlen($clean));
        return str_repeat('*',strlen($clean)-4).substr($clean,-4);
    }
}
