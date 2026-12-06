<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorBuildMatrixTest extends TestCase {
 public static function payloads(): array {return [[''],['hello'],["line1\nline2"],['café'],[str_repeat('x',4096)]];}
 #[DataProvider('payloads')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testBuild(string $payload): void {require __DIR__.'/fixtures/file-cli.php';require_once dirname(__DIR__).'/classes/generate.php';$dir=sys_get_temp_dir().'/fuel-build-'.bin2hex(random_bytes(8));$file=$dir.'/nested/file.txt';try{\Oil\Generate::create($file,$payload);self::assertSame(strlen($payload),\Oil\Generate::build());self::assertSame($payload,file_get_contents($file));}finally{if(is_file($file))unlink($file);if(is_dir($dir.'/nested'))rmdir($dir.'/nested');if(is_dir($dir))rmdir($dir);}}
}
