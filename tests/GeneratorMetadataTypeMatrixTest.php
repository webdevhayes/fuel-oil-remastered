<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorMetadataTypeMatrixTest extends TestCase {
 public static function cases(): array {return [['string','varchar','32',32],['integer','int','11',11],['int unsigned','int','11',11],['tinyint unsigned','tinyint','3',3],['bigint unsigned','bigint','20',20],['char','char','8',8],['varchar','varchar','255',255],['smallint','smallint','5',5],['mediumint','mediumint','8',8],['bigint','bigint','20',20],['decimal','decimal','10,2','10,2'],['decimal','decimal','18,6','18,6'],['float','float','8,3','8,3'],['double','double','16,4','16,4'],['enum','enum','a,b','"a","b"'],['set','set','x,y','"x","y"'],['enum','enum','"a","b"','"a","b"'],['set','set','"x","y"','"x","y"'],['binary','binary','16',16],['varbinary','varbinary','64',64],['bit','bit','1',1],['varchar','varchar','1',1],['char','char','255',255],['int','int','4',4],['tinyint','tinyint','1',1]];}
 #[DataProvider('cases')]
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testMetadata(string $input,string $type,string $constraint,mixed $expected): void {require __DIR__.'/fixtures/cli-options.php';require_once dirname(__DIR__).'/classes/generate.php';$f=\Oil\Generate::normalize_args([['name'=>'fixture','data_type'=>$input,'constraint'=>$constraint]]);self::assertSame($type,$f['fixture']['data_type']);self::assertSame($expected,$f['fixture']['constraint']);if(str_contains($input,' unsigned'))self::assertTrue($f['fixture']['unsigned']);}
}
