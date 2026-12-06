<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorFieldMatrixTest extends TestCase {
 public static function fields(): array {return [['string[32]','varchar',32],['integer[8]','int',8],['char[12]','char',12],['decimal[12,4]','decimal','12,4'],['float[8,3]','float','8,3'],['enum[a,b]','enum','"a","b"'],['set[a,b]','set','"a","b"'],['varchar[100]','varchar',100]];}
 #[DataProvider('fields')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testField(string $input,string $type,mixed $constraint): void {require __DIR__.'/fixtures/cli-options.php';require_once dirname(__DIR__).'/classes/generate.php';$f=\Oil\Generate::normalize_args(['fixture:'.$input]);self::assertSame($type,$f['fixture']['data_type']);self::assertSame($constraint,$f['fixture']['constraint']);self::assertTrue($f['id']['indexes']['PRIMARY']['primary']);}
 public static function options(): array {return [['null'],['unsigned'],['auto_increment']];}
 #[DataProvider('options')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testFlag(string $flag): void {require __DIR__.'/fixtures/cli-options.php';require_once dirname(__DIR__).'/classes/generate.php';$f=\Oil\Generate::normalize_args(['fixture:integer:'.$flag]);self::assertTrue($f['fixture'][$flag]);}
}
