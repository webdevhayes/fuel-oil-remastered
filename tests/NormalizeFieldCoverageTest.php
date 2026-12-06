<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class NormalizeFieldCoverageTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__.'/../classes/generate.php';
        if (!class_exists('Cli', false)) {
            class_alias(NormalizeFieldCoverageCli::class, 'Cli');
        }
        NormalizeFieldCoverageCli::$options = ['no-standardisation' => true, 'crud' => true];
    }

    public static function fields(): array
    {
        return [
            ['name:string', 'name', 'data_type', 'varchar'],
            ['age:integer', 'age', 'data_type', 'int'],
            ['name:varchar', 'name', 'constraint', '255'],
            ['code:char', 'code', 'constraint', '255'],
            ['age:int', 'age', 'constraint', '11'],
            ['price:decimal', 'price', 'constraint', '10,2'],
            ['score:float', 'score', 'constraint', '10,2'],
            ['name:varchar[80]', 'name', 'constraint', 80],
            ['code:char[4]', 'code', 'constraint', 4],
            ['age:int[3]', 'age', 'constraint', 3],
            ['price:decimal[12,4]', 'price', 'constraint', '12,4'],
            ['score:float[8,3]', 'score', 'constraint', '8,3'],
            ['state:enum[open,closed]', 'state', 'constraint', '"open","closed"'],
            ['flags:set[a,b,c]', 'flags', 'constraint', '"a","b","c"'],
            ['notes:text', 'notes', 'data_type', 'text'],
            ['enabled:boolean', 'enabled', 'data_type', 'boolean'],
            ['created:datetime', 'created', 'data_type', 'datetime'],
            ['payload:json', 'payload', 'data_type', 'json'],
            ['name:string:null', 'name', 'null', true],
            ['name:string:null[0]', 'name', 'null', false],
            ['age:int:unsigned', 'age', 'unsigned', true],
            ['age:int:unsigned[0]', 'age', 'unsigned', false],
            ['sequence:int:auto_increment', 'sequence', 'auto_increment', true],
            ['sequence:int:auto_increment[0]', 'sequence', 'auto_increment', false],
            ['name:string:default[guest]', 'name', 'default', 'guest'],
            ['age:int:default[0]', 'age', 'default', '0'],
            ['name:string:custom', 'name', 'custom', true],
            ['name:string:custom[value]', 'name', 'custom', 'value'],
            ['name:string', 'name', 'null', false],
            ['name:string', 'name', 'key', null],
            [['name'=>'a','data_type'=>'string'], 'a', 'data_type', 'varchar'],
            [['name'=>'a','data_type'=>'integer'], 'a', 'data_type', 'int'],
            [['name'=>'a','data_type'=>'int unsigned'], 'a', 'unsigned', true],
            [['name'=>'a','data_type'=>'bigint unsigned'], 'a', 'data_type', 'bigint'],
            [['name'=>'a','data_type'=>'int','display'=>11], 'a', 'constraint', 11],
            [['name'=>'a','data_type'=>'decimal','numeric_precision'=>9,'numeric_scale'=>3], 'a', 'constraint', '9,3'],
            [['name'=>'a','data_type'=>'enum','constraint'=>'a,b'], 'a', 'constraint', '"a","b"'],
            [['name'=>'a','data_type'=>'set','constraint'=>'"a","b"'], 'a', 'constraint', '"a","b"'],
            [['name'=>'a','data_type'=>'varchar','constraint'=>'40'], 'a', 'constraint', 40],
            [['name'=>'a','data_type'=>'double','constraint'=>'9,2'], 'a', 'constraint', '9,2'],
        ];
    }

    #[DataProvider('fields')]
    public function testFieldNormalization(string|array $field, string $name, string $key, mixed $expected): void
    {
        $result = \Oil\Generate::normalize_args([$field]);
        self::assertArrayHasKey($name, $result);
        self::assertArrayHasKey($key, $result[$name]);
        self::assertSame($expected, $result[$name][$key]);
    }

    public static function schemas(): array
    {
        return [
            [[], [], []],
            [['invalid'], [], []],
            [['name:string'], [], ['name']],
            [['name:string','age:int'], [], ['name','age']],
            [['name:string','name:text'], [], ['name']],
            [[], ['no-standardisation'=>false], ['id']],
            [['name:string'], ['no-standardisation'=>false], ['id','name']],
            [[], ['crud'=>false,'no-standardisation'=>false], ['id','created_at','updated_at']],
            [[], ['crud'=>false,'soft-delete'=>true], ['deleted_at']],
            [[], ['crud'=>false,'nestedset'=>true], ['left_id','right_id']],
        ];
    }

    #[DataProvider('schemas')]
    public function testSchemaColumns(array $fields, array $options, array $expected): void
    {
        NormalizeFieldCoverageCli::$options = $options + NormalizeFieldCoverageCli::$options;
        self::assertSame($expected, array_keys(\Oil\Generate::normalize_args($fields)));
    }
}

final class NormalizeFieldCoverageCli
{
    public static array $options = [];

    public static function option($key, $default = false)
    {
        return self::$options[$key] ?? $default;
    }

    public static function set_option($key, $value): void
    {
        self::$options[$key] = $value;
    }
}
