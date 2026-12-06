<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorNestedsetCliFixture {public static array $options=[];public static function option($name,$default=null){return self::$options[$name]??$default;}}
final class GeneratorNestedsetOptionsTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['node','item','category','folder','section','branch','group'] as $prefix)foreach([false,true] as $title)foreach([false,true] as $tree)foreach([false,true] as $custom)$r[]=[$prefix,$title,$tree,$custom];return $r;}
 #[DataProvider('cases')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testColumns(string $prefix,bool $title,bool $tree,bool $custom): void {
 require_once dirname(__DIR__).'/classes/generate.php';class_alias(GeneratorNestedsetCliFixture::class,'Cli');
 $left=$custom?$prefix.'_left':'left_id';$right=$custom?$prefix.'_right':'right_id';
 GeneratorNestedsetCliFixture::$options=['nestedset'=>true,'title'=>$title?$prefix.'_title':false,'tree-id'=>$tree?$prefix.'_tree':false,'left-id'=>$left,'right-id'=>$right,'no-timestamp'=>true];
 $fields=\Oil\Generate::normalize_args([$prefix.':string[80]']);
 self::assertSame('varchar',$fields[$prefix]['data_type']);foreach([$left,$right] as $key){self::assertSame('int',$fields[$key]['data_type']);self::assertTrue($fields[$key]['unsigned']);}
 self::assertSame($title,isset($fields[$prefix.'_title']));self::assertSame($tree,isset($fields[$prefix.'_tree']));self::assertArrayNotHasKey('created_at',$fields);
 }
}
