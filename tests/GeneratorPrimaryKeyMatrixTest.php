<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorPrimaryKeyMatrixTest extends TestCase {
 public static function keys(): array {return [['uuid','varchar',36],['code','char',12],['record_id','int',11]];}
 #[DataProvider('keys')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testExistingPrimaryKey(string $name,string $type,int $size): void {require __DIR__.'/fixtures/cli-options.php';require_once dirname(__DIR__).'/classes/generate.php';$f=\Oil\Generate::normalize_args([['name'=>$name,'data_type'=>$type,'constraint'=>$size,'indexes'=>['PRIMARY'=>['primary'=>true]]]]);self::assertArrayNotHasKey('id',$f);self::assertSame($type,$f[$name]['data_type']);self::assertTrue($f[$name]['indexes']['PRIMARY']['primary']);}
}
