<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class CommandArgumentMatrixTest extends TestCase {
 public static function arguments(): array {return [[[],[]],[['oil','g','--force','model'],[0=>'oil',1=>'g',3=>'model']],[['oil','-v'],['oil']],[['oil','  model  '],['oil','model']],[['oil','--flag=value','task'],[0=>'oil',2=>'task']],[['oil',''],['oil','']]];}
 #[DataProvider('arguments')]
 public function testArguments(array $input,array $expected): void {require_once dirname(__DIR__).'/classes/command.php';self::assertSame($expected,(new ReflectionMethod(\Oil\Command::class,'_clear_args'))->invoke(null,$input));}
}
