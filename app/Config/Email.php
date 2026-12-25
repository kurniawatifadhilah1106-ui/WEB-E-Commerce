<?php
declare(strict_types=1);
namespace Config;
use CodeIgniter\Config\BaseConfig;
class Email extends BaseConfig
{
    public string $fromEmail = '';
    public string $fromName = 'Toko Online';
    public string $protocol = 'smtp';
    public string $SMTPHost = '';
    public string $SMTPUser = '';
    public string $SMTPPass = '';
    public int $SMTPPort = 587;
    public string $SMTPCrypto = 'tls';
    public string $mailType = 'html';
    public string $charset = 'UTF-8';
    public bool $wordWrap = true;
    public int $SMTPTimeout = 10;
    public function __construct()
    {
        parent::__construct();
        $this->fromEmail=(string)env('email.fromEmail','');
        $this->SMTPHost=(string)env('email.SMTPHost','');
        $this->SMTPUser=(string)env('email.SMTPUser','');
        $this->SMTPPass=(string)env('email.SMTPPass','');
        $this->SMTPPort=(int)env('email.SMTPPort',587);
        $this->SMTPCrypto=(string)env('email.SMTPCrypto','tls');
    }
}
