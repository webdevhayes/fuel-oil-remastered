<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorSkipFileCoverageTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testSkipPreservesExistingFile(): void {
  require __DIR__.'/fixtures/model-cli-options.php';
  require_once dirname(__DIR__).'/classes/generate.php';
  $file=tempnam(sys_get_temp_dir(),'fuel-oil-');
  try {file_put_contents($file,'original');Cli::$options=['skip'=>true];\Oil\Generate::create($file,'replacement');self::assertSame([],\Oil\Generate::$create_files);self::assertSame('original',file_get_contents($file));}finally{unlink($file);}
 }
}
