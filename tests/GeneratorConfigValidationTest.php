<?php
use PHPUnit\Framework\TestCase;
final class GeneratorConfigValidationTest extends TestCase {
 public function testMissingConfigName(): void {
  require_once dirname(__DIR__).'/classes/generate.php';
  require_once dirname(__DIR__).'/classes/exception.php';
  $this->expectException(\Oil\Exception::class);
  $this->expectExceptionMessage('No config filename');
  \Oil\Generate::config([]);
 }
}
