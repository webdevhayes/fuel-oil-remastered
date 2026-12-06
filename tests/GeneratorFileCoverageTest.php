<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorFileCoverageTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testBuildCreatesFile(): void {
  require __DIR__.'/fixtures/file-cli.php';
  require_once dirname(__DIR__).'/classes/generate.php';
  $dir=sys_get_temp_dir().'/fuel-oil-'.bin2hex(random_bytes(8));
  $path=$dir.'/fixture.txt';
  try {
   \Oil\Generate::create($path,'fixture');
   self::assertFileDoesNotExist($path);
   self::assertSame(7,\Oil\Generate::build());
   self::assertSame('fixture',file_get_contents($path));
  } finally {if(is_file($path)) unlink($path); if(is_dir($dir)) rmdir($dir);}
 }
}
