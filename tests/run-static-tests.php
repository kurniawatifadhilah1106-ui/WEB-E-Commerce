<?php
declare(strict_types=1);
require __DIR__ . '/../app/Libraries/Authorization.php';
require __DIR__ . '/../app/Libraries/AuthSecurity.php';
require __DIR__ . '/../app/Libraries/CurrencyConverter.php';
use App\Libraries\Authorization;
use App\Libraries\AuthSecurity;
use App\Libraries\CurrencyConverter;
$passed=0;
$check=static function(bool $condition,string $name)use(&$passed):void{if(!$condition){fwrite(STDERR,'FAIL '.$name.PHP_EOL);exit(1);}echo 'PASS '.$name.PHP_EOL;$passed++;};
$cases = [
    [['admin'], ['operator'=>'admin','admin'=>null], ['admin','operator']],
    [['operator'], ['operator'=>'admin','admin'=>null], ['operator']],
    [['admin','auditor'], ['operator'=>'admin','admin'=>null,'auditor'=>'admin'], ['admin','auditor','operator']],
    [['a'], ['a'=>'b','b'=>'a'], ['a','b']],
    [[''], [], []],
];
foreach ($cases as $i => [$roles,$parents,$expected]) $check(Authorization::expandRoleCodes($roles,$parents)===$expected,'role hierarchy '.($i+1));
$hash=AuthSecurity::hashPassword('Toko Online!2026');
$check($hash!=='Toko Online!2026'&&AuthSecurity::verifyPassword('Toko Online!2026',$hash),'password hash and verify');
$check($hash!==AuthSecurity::hashPassword('Toko Online!2026'),'different salt for same password');
$check(!AuthSecurity::verifyPassword('wrong',$hash),'wrong password rejected');
$check(AuthSecurity::passwordErrors('abc123')!==[],'weak password rejected');
$check(AuthSecurity::passwordErrors('Toko Online!2026')===[],'strong password accepted');
$check(AuthSecurity::totpAt('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',1)==='287082','TOTP RFC vector');
$check(AuthSecurity::verifyTotp('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ','287082',59,0),'TOTP verification at RFC timestamp');
$check(!AuthSecurity::verifyTotp('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ','000000',59,0),'invalid TOTP rejected');
$secret=AuthSecurity::generateTotpSecret();
$check((bool)preg_match('/^[A-Z2-7]{32}$/',$secret),'TOTP secret generated');
putenv('TOKO_ENCRYPTION_KEY=unit-test-key-that-is-long-enough-32chars');
$encrypted=AuthSecurity::encryptTotpSecret($secret);
$check($encrypted!==$secret&&AuthSecurity::decryptTotpSecret($encrypted)===$secret,'TOTP secret encryption roundtrip');
$converter=new CurrencyConverter();
$check($converter->convert(123.456,'IDR','IDR')===123.46,'same-currency conversion');
$invalidCurrency=false;try{$converter->convert(10,'USDX','IDR');}catch(InvalidArgumentException $e){$invalidCurrency=true;}
$check($invalidCurrency,'invalid currency code rejected');
$negativeAmount=false;try{$converter->convert(-1,'USD','IDR');}catch(InvalidArgumentException $e){$negativeAmount=true;}
$check($negativeAmount,'negative conversion amount rejected');
$token=AuthSecurity::createToken();
$check(strlen($token)===64&&AuthSecurity::hashToken($token)!==$token,'single-use token material and hash');
$check($token!==AuthSecurity::createToken(),'random tokens are unique');
// Webhook signature: payload integrity and secret binding.
require_once __DIR__ . '/../app/Libraries/WebhookSigner.php';
require_once __DIR__ . '/../app/Libraries/SensitiveDataCipher.php';
require_once __DIR__ . '/../app/Libraries/AiVectorSearch.php';
require_once __DIR__ . '/../app/Libraries/DataMasker.php';
$payload = '{"event":"order.paid","id":123}';
$sig = \App\Libraries\WebhookSigner::sign($payload, 'unit-secret');
$check(\App\Libraries\WebhookSigner::verify($payload, 'unit-secret', $sig), 'webhook signature valid');
$check(!\App\Libraries\WebhookSigner::verify($payload . ' ', 'unit-secret', $sig), 'webhook signature rejects changed payload');
$check(!\App\Libraries\WebhookSigner::verify($payload, 'wrong-secret', $sig), 'webhook signature rejects wrong secret');


$cipherKey = random_bytes(32);
$cipherText = \App\Libraries\SensitiveDataCipher::encrypt('nomor-identitas-rahasia', $cipherKey);
$check($cipherText !== 'nomor-identitas-rahasia' && \App\Libraries\SensitiveDataCipher::decrypt($cipherText, $cipherKey) === 'nomor-identitas-rahasia', 'personal data AES-256-GCM roundtrip');
$wrongKeyRejected = false;
try { \App\Libraries\SensitiveDataCipher::decrypt($cipherText, random_bytes(32)); } catch (\RuntimeException $e) { $wrongKeyRejected = true; }
$check($wrongKeyRejected, 'personal data ciphertext rejects wrong key');
$rotationKey = random_bytes(32);
$rotatedCipher = \App\Libraries\SensitiveDataCipher::rotate($cipherText,$cipherKey,$rotationKey);
$check(\App\Libraries\SensitiveDataCipher::decrypt($rotatedCipher,$rotationKey)==='nomor-identitas-rahasia', 'personal data key rotation preserves plaintext');
$hexKey = bin2hex(random_bytes(32));
$hexCipher = \App\Libraries\SensitiveDataCipher::encrypt('hex-key-test',$hexKey);
$check(\App\Libraries\SensitiveDataCipher::decrypt($hexCipher,$hexKey)==='hex-key-test', 'personal data cipher accepts 64-char hex key');
$similarity = \App\Libraries\AiVectorSearch::cosineSimilarity([1,0,0],[1,0,0]);
$check(abs($similarity - 1.0) < 0.000001, 'embedding cosine similarity identical vector');
$orthogonal = \App\Libraries\AiVectorSearch::cosineSimilarity([1,0],[0,1]);
$check(abs($orthogonal) < 0.000001, 'embedding cosine similarity orthogonal vector');
$dimensionRejected = false;
try { \App\Libraries\AiVectorSearch::cosineSimilarity([1,2],[1]); } catch (\InvalidArgumentException $e) { $dimensionRejected = true; }
$check($dimensionRejected, 'embedding cosine rejects mismatched dimensions');
$maskedEmail = \App\Libraries\DataMasker::email('kurnia@example.com');
$check(str_starts_with($maskedEmail,'k') && str_ends_with($maskedEmail,'@example.com') && !str_contains($maskedEmail,'kurnia'), 'email masking hides local part');
$maskedPhone = \App\Libraries\DataMasker::phone('081234567890');
$check(str_ends_with($maskedPhone,'7890') && !str_contains($maskedPhone,'0812'), 'phone masking preserves last four digits only');
$evaluation = json_decode((string)file_get_contents(__DIR__.'/../docs/ai/evaluation-cases.json'),true);
$check(is_array($evaluation) && count($evaluation['cases']??[])===20, 'AI evaluation dataset contains 20 cases');

require_once __DIR__ . '/../app/Libraries/AiGovernance.php';
require_once __DIR__ . '/../app/Libraries/WebhookUrlGuard.php';
$privateText = 'Hubungi user@example.com atau 081234567890. NIK 1234567890123456';
$redacted = \App\Libraries\AiGovernance::redact($privateText);
$check(!str_contains($redacted, 'user@example.com') && str_contains($redacted, '[EMAIL]'), 'AI redacts email');
$check(!str_contains($redacted, '081234567890') && str_contains($redacted, '[NOMOR_TELEPON]'), 'AI redacts phone');
$check(!str_contains($redacted, '1234567890123456') && str_contains($redacted, '[NIK_ATAU_KARTU]'), 'AI redacts 16 digit identifiers');
$check(\App\Libraries\AiGovernance::requiresHumanApproval('critical'), 'AI requires approval for critical risk');
$check(!\App\Libraries\AiGovernance::requiresHumanApproval('formatting'), 'AI low risk can proceed');
$check(!\App\Libraries\WebhookUrlGuard::isAllowed('http://example.com/hook'), 'webhook rejects HTTP');
$check(!\App\Libraries\WebhookUrlGuard::isAllowed('https://127.0.0.1/hook'), 'webhook rejects loopback IP');
$check(!\App\Libraries\WebhookUrlGuard::isAllowed('https://localhost/hook'), 'webhook rejects localhost');
echo $passed.'/'.$passed.' standalone tests passed'.PHP_EOL;
