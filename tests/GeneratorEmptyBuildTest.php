<?php
use PHPUnit\Framework\TestCase;
final class GeneratorEmptyBuildTest extends TestCase {
 public function testEmptyBuild(): void {require_once dirname(__DIR__).'/classes/generate.php';$files=\Oil\Generate::$create_files;$folders=\Oil\Generate::$create_folders;try{\Oil\Generate::$create_files=[];\Oil\Generate::$create_folders=[];self::assertTrue(\Oil\Generate::build());}finally{\Oil\Generate::$create_files=$files;\Oil\Generate::$create_folders=$folders;}}
}
