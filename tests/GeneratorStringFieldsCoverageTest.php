<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorStringFieldsCoverageTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testStringFieldDefinitions(): void {
  require __DIR__.'/fixtures/cli-options.php';
  require_once dirname(__DIR__).'/classes/generate.php';
  $fields=\Oil\Generate::normalize_args(['title:string[80]','count:integer','price:decimal[10,2]','state:enum[open,closed]','invalid']);
  self::assertSame('varchar',$fields['title']['data_type']);
  self::assertSame(80,$fields['title']['constraint']);
  self::assertSame('int',$fields['count']['data_type']);
  self::assertSame('10,2',$fields['price']['constraint']);
  self::assertSame('"open","closed"',$fields['state']['constraint']);
  self::assertArrayNotHasKey('invalid',$fields);
  self::assertTrue($fields['id']['indexes']['PRIMARY']['primary']);
 }
}
