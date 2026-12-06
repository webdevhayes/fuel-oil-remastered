<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorTaskMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['fixture','report','cleanup','daily','export'] as $name)foreach(['start','finish','refresh','status','process'] as $action)foreach([false,true] as $multiple)$r[]=[$name,$action,$multiple];return $r;}
 #[DataProvider('cases')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testTask(string $name,string $action,bool $multiple): void {$core=getenv('FUEL_CORE_CHECKOUT') ?: dirname(__DIR__,2).'/fuel-core-remastered'; require_once $core.'/tests/remaster/bootstrap.php'; require_once dirname(__DIR__).'/classes/generate.php';if(!class_exists('Cli',false))class_alias(GeneratorTaskCliFixture::class,'Cli');$args=[$name,$action];if($multiple)$args[]='secondary';\Oil\Generate::$create_files=[];\Oil\Generate::$create_folders=[];\Oil\Generate::task($args,false);$file=\Oil\Generate::$create_files[0];self::assertStringEndsWith('/tasks/'.$name.'.php',$file['path']);self::assertStringContainsString('class '.ucfirst($name),$file['contents']);self::assertStringContainsString('function run(',$file['contents']);self::assertStringContainsString('function '.$action.'(',$file['contents']);if($multiple)self::assertStringContainsString('function secondary(',$file['contents']);}
}
final class GeneratorTaskCliFixture {public static function option($name,$default=null){return $default;}public static function color($text,$color){return $text;}public static function write($text,$color=null){}}
