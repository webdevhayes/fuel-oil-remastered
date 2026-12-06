<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RefineDispatchMatrixTest extends TestCase
{
    public static function cases(): array
    {
        $cases = [];
        foreach (['matrix','MATRIX','matrix:run','MATRIX:RUN','matrix:echoargs'] as $task) {
            foreach ([[],['0'],['hello'],['a','b'],['Café','two words']] as $args) {
                $cases[] = [$task,$args,implode('|',$args)];
            }
        }
        return $cases;
    }

    #[DataProvider('cases')]
    public function testTaskDispatch(string $task,array $args,string $expected): void
    {
        $this->runFixture($task,$args,'result:'.$expected);
    }

    public static function missing(): array
    {
        return array_map(static fn($name)=>[$name], ['missing','unknown','absent','nonexistent','invalid','unavailable','undefined','unregistered','notfound','other']);
    }

    #[DataProvider('missing')]
    public function testMissingTask(string $task): void
    {
        $this->runFixture($task,[],'Task "'.$task.'" does not exist.');
    }

    public static function commands(): array
    {
        return array_map(static fn($name)=>[$name], ['missing','unknown','absent','invalid','other','undefined','notfound','unavailable','unregistered','nonexistent']);
    }

    #[DataProvider('commands')]
    public function testMissingCommand(string $command): void
    {
        $this->runFixture('matrix:'.$command,[],'does not have a command called "'.$command.'"');
    }

    public static function help(): array
    {
        return [[''],['help'],['HELP'],['matrix:help'],['MATRIX:HELP']];
    }

    #[DataProvider('help')]
    public function testHelp(string $task): void
    {
        $this->runFixture($task,[],str_contains(strtolower($task),':')?'task help':'Available tasks:');
    }

    private function runFixture(string $task,array $args,string $expected): void
    {
        $file = tempnam(sys_get_temp_dir(),'oil-task-');
        file_put_contents($file, '<?php namespace Fuel\Tasks; class Matrix { public function run(...$args) { return "result:".implode("|",$args); } public function echoargs(...$args) { return $this->run(...$args); } public function help() { return "task help"; } }');
        $fixture = <<<'PHP'
class Finder {
    public static function search($dir,$task) { return $task === 'matrix' ? TASK_FILE : false; }
    public static function instance() { return new self; }
    public function list_files($dir) { return []; }
}
class Module { public static function loaded() { return []; } }
class Cli {
    public static function option($key) { return false; }
    public static function write($text) { echo $text."\n"; }
}
function call_fuel_func_array($callable,$args) { return call_user_func_array($callable,$args); }
PHP;
        $root = dirname(__DIR__);
        $script = 'define("TASK_FILE",'.var_export($file,true).');'.$fixture
            .'require '.var_export($root.'/classes/exception.php',true).';'
            .'require '.var_export($root.'/classes/refine.php',true).';'
            .'try { \Oil\Refine::run('.var_export($task,true).','.var_export($args,true).'); } catch (\Oil\Exception $e) { echo $e->getMessage(); }';
        try {
            $process = proc_open([PHP_BINARY,'-r',$script],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
            self::assertIsResource($process);
            $output = stream_get_contents($pipes[1]);
            $errors = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0,proc_close($process),$errors);
            self::assertStringContainsString($expected,$output);
        } finally {
            unlink($file);
        }
    }
}
