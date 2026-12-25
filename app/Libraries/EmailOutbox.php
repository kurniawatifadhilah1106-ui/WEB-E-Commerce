<?php
declare(strict_types=1);
namespace App\Libraries;

/** Durable email queue; delivery is at-least-once and deduplicated at enqueue time. */
final class EmailOutbox
{
    public function enqueue(string $dedupeKey,string $recipient,string $subject,string $html): int
    {
        if(trim($dedupeKey)===''||!filter_var($recipient,FILTER_VALIDATE_EMAIL)||trim($subject)===''||trim($html)==='')throw new \InvalidArgumentException('Data email tidak valid.');
        $db=db_connect();
        $db->query("INSERT INTO email_outbox (dedupe_key,recipient,subject,body_html,status,attempts,available_at,created_at,updated_at) VALUES (?,?,?,?, 'menunggu',0,NOW(),NOW(),NOW()) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)",[
            substr($dedupeKey,0,120),$recipient,substr($subject,0,190),$html,
        ]);
        return (int)$db->insertID();
    }
}
