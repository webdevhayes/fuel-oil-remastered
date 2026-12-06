<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class RefineMissingTaskMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['report','export','cleanup','import','backup','restore','refresh','publish','archive','deploy'] as $task)foreach(['x','xx','xxx','xxxx','xxxxx'] as $suffix)$r[]=[$task.$suffix,$task];return $r;}
 #[DataProvider('cases')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testMissing(string $task,string $suggestion): void {require_once dirname(__DIR__).'/classes/refine.php';require_once dirname(__DIR__).'/classes/exception.php';$dir=sys_get_temp_dir().'/fuel-refine-'.bin2hex(random_bytes(8));mkdir($dir);mkdir($dir.'/tasks');file_put_contents($dir.'/tasks/'.$suggestion.'.php','<?php');$core=getenv('FUEL_CORE_CHECKOUT');require_once $core.'/tests/remaster/bootstrap.php';$finder=\Finder::forge([$dir.DIRECTORY_SEPARATOR]);$registry=new ReflectionProperty(\Fuel\Core\Finder::class,'instance');$registry->setValue(null,$finder);self::assertContains($dir.'/tasks/'.$suggestion.'.php',\Finder::instance()->list_files('tasks'));$this->expectException(\Oil\Exception::class);$this->expectExceptionMessage('Task "'.$task.'" does not exist. Did you mean "'.$suggestion.'"?');try{\Oil\Refine::run($task);}finally{unlink($dir.'/tasks/'.$suggestion.'.php');rmdir($dir.'/tasks');rmdir($dir);}}
}
final class MissingTaskFinderFixture {public static array $files=[];public static function search($dir,$name){return false;}public static function instance(){return new self;}public function list_files($dir){return self::$files;}}
