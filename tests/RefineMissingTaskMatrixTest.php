<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class RefineMissingTaskMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['report','export','cleanup','import','backup','restore','refresh','publish','archive','deploy'] as $task)foreach(['','x','xx','xxx','xxxx'] as $suffix)$r[]=[$task.$suffix,$task];return $r;}
 #[DataProvider('cases')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testMissing(string $task,string $suggestion): void {require_once dirname(__DIR__).'/classes/refine.php';require_once dirname(__DIR__).'/classes/exception.php';if(!class_exists('Finder',false))class_alias(MissingTaskFinderFixture::class,'Finder');MissingTaskFinderFixture::$files=['/tmp/'.$suggestion.'.php'];$this->expectException(\Oil\Exception::class);$this->expectExceptionMessage('Task "'.$task.'" does not exist. Did you mean "'.$suggestion.'"?');\Oil\Refine::run($task);}
}
final class MissingTaskFinderFixture {public static array $files=[];public static function search($dir,$name){return false;}public static function instance(){return new self;}public function list_files($dir){return self::$files;}}
