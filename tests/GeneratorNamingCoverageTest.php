<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
require_once dirname(__DIR__).'/classes/generate.php';
final class GeneratorNamingCoverageTest extends TestCase {
 public static function names(): array {
  return [['',''],['user','User'],['user_profile','User_Profile'],['user profile','User_Profile'],['UserProfile','UserProfile'],['user-profile','User_profile']];
 }
 #[DataProvider('names')]
 public function testClassNames(string $input,string $expected): void {
  self::assertSame($expected,\Oil\Generate::class_name($input));
 }
}
