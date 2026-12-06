<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class RefineMethodRound5Test extends TestCase {
 public static function cases(): array {
  $r=[];foreach(['missing','unknown','privateaction','_init','absent'] as $method)foreach(['one','two','0','','café'] as $arg)foreach([false,true] as $help)$r[]=[$method,$arg,$help];return $r;
 }
 #[DataProvider('cases')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testDispatch(string $method,string $arg,bool $help): void {
  $core=getenv('FUEL_CORE_CHECKOUT') ?: dirname(__DIR__,2).'/fuel-core-remastered';
  require_once $core.'/base.php';
  require_once dirname(__DIR__).'/classes/refine.php';
  $file=tempnam(sys_get_temp_dir(),'fuel-refine-');
  file_put_contents($file,'<?php namespace Fuel\\Tasks; class Roundfive { public function run($arg){return "run:".$arg;} public function help($arg){return "help:".$arg;} private function privateaction($arg){return "private";} protected static function _init(){} }');
  try {
   class_alias(Round5Finder::class,'Finder');class_alias(Round5Cli::class,'Cli');
   Round5Finder::$file=$file;Round5Cli::$help=$help;
   \Oil\Refine::run('roundfive:'.$method,[$arg]);
   if($help){self::assertSame(['help:'.$arg],Round5Cli::$messages);}
   else {
    self::assertStringContainsString('does not have a command called "'.$method.'"',Round5Cli::$messages[0]);
    self::assertContains('php oil [r|refine] Roundfive:run',Round5Cli::$messages);
    self::assertContains('php oil [r|refine] Roundfive:help',Round5Cli::$messages);
    self::assertNotContains('php oil [r|refine] Roundfive:privateaction',Round5Cli::$messages);
    self::assertNotContains('php oil [r|refine] Roundfive:_init',Round5Cli::$messages);
   }
  } finally {unlink($file);}
 }
}
final class Round5Finder {public static string $file;public static function search($dir,$name){return self::$file;}}
final class Round5Cli {public static bool $help;public static array $messages=[];public static function option($name){return self::$help;}public static function write($message){self::$messages[]=$message;}}
