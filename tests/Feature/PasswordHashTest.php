<?php
namespace Tests\Feature;
use PHPUnit\Framework\TestCase;
class PasswordHashTest extends TestCase {
 public function testPasswordHashIsNotPlainTextAndCanBeVerified(): void {
  $plain='RahasiaKuat123!'; $hash=password_hash($plain,PASSWORD_DEFAULT);
  $this->assertNotSame($plain,$hash); $this->assertTrue(password_verify($plain,$hash));
 }
 public function testSamePasswordGetsDifferentSaltedHashes(): void {
  $plain='RahasiaKuat123!'; $this->assertNotSame(password_hash($plain,PASSWORD_DEFAULT),password_hash($plain,PASSWORD_DEFAULT));
 }
}
