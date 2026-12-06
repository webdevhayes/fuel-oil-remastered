<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class ControllerGenerationCliFixture {public static array $options=[];public static function option($name,$default=null){return self::$options[$name]??$default;}public static function color($text,$color){return $text;}public static function write($text,$color=null){}}
final class ControllerGenerationMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['report','account','category','dashboard','profile'] as $name)foreach(['index','show','edit','create','status'] as $action)foreach([false,true] as $presenter)$r[]=[$name,$action,$presenter];return $r;}
 #[DataProvider('cases')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testController(string $name,string $action,bool $presenter): void {
 require_once getenv('FUEL_CORE_CHECKOUT').'/tests/remaster/bootstrap.php';require_once dirname(__DIR__).'/classes/generate.php';
 if(!class_exists('Cli',false))class_alias(ControllerGenerationCliFixture::class,'Cli');
 ControllerGenerationCliFixture::$options=['with-presenter'=>$presenter];
 $template=APPPATH.'views/template.php';$created=!is_file($template);if($created){if(!is_dir(dirname($template)))mkdir(dirname($template),0777,true);file_put_contents($template,'fixture');}
 try{\Oil\Generate::$create_files=[];\Oil\Generate::$create_folders=[];\Oil\Generate::controller([$name,$action],false);
 $files=array_column(\Oil\Generate::$create_files,'contents','path');$controller=APPPATH.'classes/controller/'.$name.'.php';$view=APPPATH.'views/'.$name.'/'.$action.'.php';
 self::assertArrayHasKey($controller,$files);self::assertStringContainsString('function action_'.$action.'()',$files[$controller]);self::assertArrayHasKey($view,$files);self::assertStringContainsString($name.'/'.$action,$files[$view]);self::assertSame($presenter,isset($files[APPPATH.'classes/presenter/'.$name.'/'.$action.'.php']));
 }finally{if($created)unlink($template);}
 }
}
