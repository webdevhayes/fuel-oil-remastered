<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorModelOptionsCoverageTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testModelOptions(): void {
  require __DIR__.'/fixtures/model-cli-options.php';
  require_once dirname(__DIR__).'/classes/generate.php';
  Cli::$options=['soft-delete'=>true];
  $fields=\Oil\Generate::normalize_args(['name:string[50]']);
  self::assertArrayHasKey('deleted_at',$fields);
  self::assertArrayHasKey('created_at',$fields);
  self::assertArrayHasKey('updated_at',$fields);
  Cli::$options=['temporal'=>true];
  $fields=\Oil\Generate::normalize_args(['name:string[50]']);
  self::assertTrue($fields['temporal_start']['indexes']['PRIMARY']['primary']);
  self::assertArrayHasKey('temporal_end',$fields);
  self::assertArrayNotHasKey('created_at',$fields);
  Cli::$options=['nestedset'=>true,'title'=>true,'tree-id'=>true];
  $fields=\Oil\Generate::normalize_args(['name:string[50]']);
  foreach(['left_id','right_id','title','tree_id'] as $key) self::assertArrayHasKey($key,$fields);
  Cli::$options=['no-standardisation'=>true];
  $fields=\Oil\Generate::normalize_args(['name:string[50]']);
  self::assertArrayNotHasKey('id',$fields);
  self::assertArrayNotHasKey('created_at',$fields);
 }
}
