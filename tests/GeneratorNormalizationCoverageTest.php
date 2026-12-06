<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorNormalizationCoverageTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testDatabaseColumnNormalization(): void {
  require __DIR__.'/fixtures/cli-options.php';
  require_once dirname(__DIR__).'/classes/generate.php';
  $fields=\Oil\Generate::normalize_args([
   ['name'=>'title','data_type'=>'string','constraint'=>80],
   ['name'=>'count','data_type'=>'integer','display'=>11],
   ['name'=>'price','data_type'=>'decimal','numeric_precision'=>10,'numeric_scale'=>2],
   ['name'=>'state','data_type'=>'enum','constraint'=>'open,closed'],
   ['name'=>'total','data_type'=>'int unsigned'],
  ]);
  self::assertSame('varchar',$fields['title']['data_type']);
  self::assertSame(80,$fields['title']['constraint']);
  self::assertSame('int',$fields['count']['data_type']);
  self::assertSame(11,$fields['count']['constraint']);
  self::assertSame('10,2',$fields['price']['constraint']);
  self::assertSame('"open","closed"',$fields['state']['constraint']);
  self::assertTrue($fields['total']['unsigned']);
  self::assertTrue($fields['id']['auto_increment']);
 }
}
