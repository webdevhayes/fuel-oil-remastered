<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorCustomColumnsMatrixTest extends TestCase {
 public static function options(): array {return [[['soft-delete'=>true,'deleted-at'=>'removed_at'],['removed_at'],['deleted_at']],[['temporal'=>true,'temporal-start'=>'valid_from','temporal-end'=>'valid_until'],['valid_from','valid_until'],['temporal_start','temporal_end','created_at']],[['nestedset'=>true,'left-id'=>'lft','right-id'=>'rgt','title'=>'label','tree-id'=>'tree'],['lft','rgt','label','tree'],['left_id','right_id','title','tree_id']],[['created-at'=>'created','updated-at'=>'updated'],['created','updated'],['created_at','updated_at']],[['no-timestamp'=>true],['id'],['created_at','updated_at']],[['no-standardisation'=>true],['fixture'],['id','created_at','updated_at']]];}
 #[DataProvider('options')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testCustomColumns(array $options,array $present,array $absent): void {require __DIR__.'/fixtures/model-cli-options.php';require_once dirname(__DIR__).'/classes/generate.php';Cli::$options=$options;$f=\Oil\Generate::normalize_args(['fixture:string']);foreach($present as $key)self::assertArrayHasKey($key,$f);foreach($absent as $key)self::assertArrayNotHasKey($key,$f);}
}
