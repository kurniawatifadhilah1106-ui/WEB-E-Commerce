<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Libraries\WebhookSigner;
use PHPUnit\Framework\TestCase;
final class WebhookSignerTest extends TestCase
{
    public function testSignatureCanBeVerified(): void
    {
        $payload='{"event":"order.paid","id":123}';
        $signature=WebhookSigner::sign($payload,'unit-test-secret');
        self::assertStringStartsWith('sha256=', $signature);
        self::assertTrue(WebhookSigner::verify($payload,'unit-test-secret',$signature));
    }
    public function testModifiedPayloadIsRejected(): void
    {
        $signature=WebhookSigner::sign('{"amount":100}','secret');
        self::assertFalse(WebhookSigner::verify('{"amount":1000}','secret',$signature));
    }
    public function testModifiedSecretIsRejected(): void
    {
        $signature=WebhookSigner::sign('payload','secret-a');
        self::assertFalse(WebhookSigner::verify('payload','secret-b',$signature));
    }
}
