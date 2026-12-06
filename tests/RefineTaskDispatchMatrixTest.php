<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class RefineTaskDispatchMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['fixture','FIXTURE','Fixture'] as $name)foreach(['',':run',':custom',':help'] as $suffix)foreach(['one','two'] as $arg)$r[]=[$name.$suffix,$suffix,$arg];return $r;}
 #[DataProvider('cases')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testDispatch(string $task,string $suffix,string $arg): void {
 $core=getenv('FUEL_CORE_CHECKOUT') ?: dirname(__DIR__,2).'/fuel-core-remastered';
 self::assertFileExists($core.'/base.php');
 require_once $core.'/base.php';
 self::assertTrue(function_exists('call_fuel_func_array'));
 require_once dirname(__DIR__).'/classes/refine.php';
 $file=tempnam(sys_get_temp_dir(),'fuel-task-');file_put_contents($file,'<?php namespace Fuel\\Tasks; class Fixture { public function run($arg){return "run:".$arg;} public function custom($arg){return "custom:".$arg;} public function help($arg){return "help:".$arg;} }');
 try{if(!class_exists('Finder',false))class_alias(RefineFinderFixture::class,'Finder');if(!class_exists('Cli',false))class_alias(RefineCliFixture::class,'Cli');RefineFinderFixture::$file=$file;RefineCliFixture::$messages=[];\Oil\Refine::run($task,[$arg]);self::assertSame([($suffix===''?'run':substr($suffix,1)).':'.$arg],RefineCliFixture::$messages);}finally{unlink($file);}
 }
}
final class RefineFinderFixture {public static string $file;public static function search($dir,$name){return self::$file;}}
final class RefineCliFixture {public static array $messages=[];public static function option($name){return false;}public static function write($message){self::$messages[]=$message;}}
