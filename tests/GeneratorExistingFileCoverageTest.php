<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorExistingFileCoverageTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testExistingFileRejected(): void {
  require __DIR__.'/fixtures/file-cli.php';
  require_once dirname(__DIR__).'/classes/generate.php';
  require_once dirname(__DIR__).'/classes/exception.php';
  $file=tempnam(sys_get_temp_dir(),'fuel-oil-');
  try {
   $this->expectException(\Oil\Exception::class);
   \Oil\Generate::create($file,'replacement');
  } finally {unlink($file);}
 }
}
