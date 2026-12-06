<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorMetadataBoundaryTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testColumnMetadata(): void {
 require __DIR__.'/fixtures/cli-options.php';
 require_once dirname(__DIR__).'/classes/generate.php';
 $fields=\Oil\Generate::normalize_args([['name'=>'amount','data_type'=>'decimal','numeric_precision'=>12,'numeric_scale'=>4],['name'=>'quantity','data_type'=>'int unsigned','display'=>8],['name'=>'status','data_type'=>'enum','constraint'=>'"open","closed"']]);
 self::assertSame('12,4',$fields['amount']['constraint']);
 self::assertSame('int',$fields['quantity']['data_type']);
 self::assertTrue($fields['quantity']['unsigned']);
 self::assertSame(8,$fields['quantity']['constraint']);
 self::assertSame('"open","closed"',$fields['status']['constraint']);
 }
}
