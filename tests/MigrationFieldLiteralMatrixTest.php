<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__).'/classes/generate/migration/actions.php';

final class MigrationFieldLiteralMatrixTest extends TestCase
{
    public static function cases(): array
    {
        $cases = [];
        foreach (['varchar','text','char','string','json'] as $type) {
            foreach (['plain',"O'Reilly",'a\\b',"a\\'b",'0','Café','日本語',"line\nbreak",'$value',''] as $value) {
                $cases[] = [$type,$value];
            }
        }
        return $cases;
    }

    #[DataProvider('cases')]
    public function testGeneratedFieldPreservesLiteral(string $type,string $value): void
    {
        $method = new ReflectionMethod(\Oil\Generate_Migration_Actions::class,'_generate_field_string');
        [$up,$down,$primary,$indexes] = $method->invoke(null,['label'=>['data_type'=>$type,'default'=>$value,'null'=>false]]);
        token_get_all('<?php return array('.$up.');',TOKEN_PARSE);
        self::assertStringContainsString(var_export($value,true),$up);
        self::assertStringContainsString("'type' => ".var_export($type,true),$up);
        self::assertStringContainsString("'null' => false",$up);
        self::assertSame("\t\t\t'label'",$down);
        self::assertSame([],$primary);
        self::assertSame([],$indexes);
    }
}
