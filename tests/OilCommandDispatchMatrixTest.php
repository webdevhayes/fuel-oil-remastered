<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OilCommandDispatchMatrixTest extends TestCase
{
    public static function arguments(): array
    {
        return [
            [[],[]],
            [['oil'],['oil']],
            [['oil','generate'],['oil','generate']],
            [['oil','--force'],['oil']],
            [['oil','-f'],['oil']],
            [['oil','--group=unit','test'],[0=>'oil',2=>'test']],
            [['oil','test','--debug'],['oil','test']],
            [['oil','  test  '],['oil','test']],
            [['oil',"\trefine\r\n"],['oil','refine']],
            [['oil',''],['oil','']],
            [['oil','0'],['oil','0']],
            [['oil','--'],['oil']],
            [['oil','-'],['oil']],
            [['oil','--file=a b.php'],['oil']],
            [['oil','task','a-b'],['oil','task','a-b']],
            [['oil','task','a:b'],['oil','task','a:b']],
            [['oil','task','a/b'],['oil','task','a/b']],
            [['oil','task','é'],['oil','task','é']],
            [['oil','task','two words'],['oil','task','two words']],
            [['oil','-q','-f','task'],[0=>'oil',3=>'task']],
            [['oil','task','--x=0'],['oil','task']],
            [['oil','task','--x='],['oil','task']],
            [['oil','task','--x=false'],['oil','task']],
            [['oil','task','-1'],['oil','task']],
            [['oil','task','a=b'],['oil','task','a=b']],
        ];
    }

    #[DataProvider('arguments')]
    public function testArgumentFiltering(array $input, array $expected): void
    {
        require_once __DIR__.'/../classes/command.php';
        self::assertSame($expected, (new ReflectionMethod(\Oil\Command::class, '_clear_args'))->invoke(null, $input));
    }

    public static function helpCommands(): array
    {
        return [
            [[], 'Usage:'],
            [['help'], 'Usage:'],
            [['unknown'], 'Usage:'],
            [['g','help'], 'Usage:'],
            [['generate','help'], 'Usage:'],
            [['g','unknown'], 'Usage:'],
            [['generate','unknown'], 'Usage:'],
            [['c','help'], 'Usage:'],
            [['console','help'], 'Usage:'],
            [['p','help'], 'Usage:'],
            [['package','help'], 'Usage:'],
            [['p','unknown'], 'Usage:'],
            [['package','unknown'], 'Usage:'],
            [['t','help'], 'php oil [t|test]'],
            [['test','help'], 'php oil [t|test]'],
            [['s','help'], 'php oil [s|server]'],
            [['server','help'], 'php oil [s|server]'],
            [['create'], 'valid FuelPHP installation'],
            [['--force'], 'Usage:'],
            [['--quiet'], 'Usage:'],
            [['--skip'], 'Usage:'],
            [['  help  '], 'Usage:'],
            [['test','help','--debug'], 'php oil [t|test]'],
            [['server','help','--port=8080'], 'php oil [s|server]'],
            [['generate','help','--force'], 'Usage:'],
        ];
    }

    #[DataProvider('helpCommands')]
    public function testHelpDispatch(array $args, string $expected): void
    {
        $fixture = <<<'PHP'
class Config { public static function load(...$args) {} }
class Cli {
    public static function option($key, $default = false) { return $default; }
    public static function write($text, ...$args) { echo $text; }
}
PHP;
        $root = dirname(__DIR__);
        $script = $fixture;
        foreach (['command','generate','console','package'] as $class) {
            $script .= 'require_once '.var_export($root.'/classes/'.$class.'.php', true).';';
        }
        $script .= '\Oil\Command::init('.var_export(array_merge(['oil'], $args), true).');';
        $process = proc_open([PHP_BINARY, '-r', $script], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        self::assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $errors);
        self::assertStringContainsString($expected, $output);
    }
}
