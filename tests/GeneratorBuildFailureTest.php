<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorBuildFailureTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testCannotOpenDirectoryAsFile(): void {require __DIR__.'/fixtures/file-cli.php';require_once dirname(__DIR__).'/classes/generate.php';require_once dirname(__DIR__).'/classes/exception.php';$dir=sys_get_temp_dir().'/fuel-oil-'.bin2hex(random_bytes(8));mkdir($dir);try{\Oil\Generate::create($dir,'fixture');$this->expectException(\Oil\Exception::class);$this->expectExceptionMessage('Cannot open file');\Oil\Generate::build();}finally{rmdir($dir);}}
}
