<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorForceFileCoverageTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testForceQueuesReplacement(): void {
 require __DIR__.'/fixtures/model-cli-options.php';
 require_once dirname(__DIR__).'/classes/generate.php';
 $file=tempnam(sys_get_temp_dir(),'fuel-oil-');
 try {file_put_contents($file,'original');Cli::$options=['force'=>true];\Oil\Generate::create($file,'replacement');self::assertSame($file,\Oil\Generate::$create_files[0]['path']);self::assertSame('replacement',\Oil\Generate::$create_files[0]['contents']);self::assertSame('original',file_get_contents($file));}finally{unlink($file);}
 }
}
