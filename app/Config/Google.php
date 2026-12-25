<?php
declare(strict_types=1);
namespace Config;
use CodeIgniter\Config\BaseConfig;
class Google extends BaseConfig
{
    public string $clientId='';
    public string $clientSecret='';
    public string $redirectUri='';
    public function __construct()
    {
        parent::__construct();
        $this->clientId=(string)env('google.clientId','');
        $this->clientSecret=(string)env('google.clientSecret','');
        $this->redirectUri=(string)env('google.redirectUri',site_url('oauth/google/callback'));
    }
}
