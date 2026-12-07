<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class OilCommandLifecycleCoverageTest extends TestCase
{
    protected function setUp(): void {require __DIR__.'/fixtures/OilCoverageRuntime.php';OilCoverageRuntime::boot();}
    public static function helpCases(): array {
        return [[[], 'Usage:'],[['unknown'],'Usage:'],[['generate','unknown'],'Usage:'],[['console','help'],'php oil [c|console]'],[['package','unknown'],'php oil [p|package]'],[['test','help'],'php oil [t|test]'],[['server','help'],'php oil [s|server]'],[['create'],'valid FuelPHP installation'],[['refine'],'php oil [r|refine]']];
    }
    #[DataProvider('helpCases')]
    public function testHelpDispatchRunsRealOilClasses(array $args,string $expected): void {
        ob_start();try{\Oil\Command::init(array_merge(['oil'],$args));$output=ob_get_contents();}finally{ob_end_clean();}
        self::assertStringContainsString($expected,$output.implode("\n",Cli::$messages));
    }
    public function testVersionOptionReportsFrameworkEnvironment(): void {
        Cli::$options=['version'=>true];\Oil\Command::init(['oil']);
        self::assertSame(['Fuel: '.Fuel::VERSION.' running in "'.Fuel::TEST.'" mode'],Cli::$messages);
    }
    public function testCommandDispatchBuildsARealTaskAndConfiguration(): void {
        \Oil\Command::init(['oil','generate','task','coveragejob','process']);
        self::assertFileExists(APPPATH.'tasks/coveragejob.php');
        self::assertStringContainsString('function process(',file_get_contents(APPPATH.'tasks/coveragejob.php'));
        OilCoverageRuntime::resetGenerator();
        \Oil\Command::init(['oil','g','config','lifecycle','enabled:yes']);
        self::assertSame(['enabled'=>'yes'],require APPPATH.'config/lifecycle.php');
    }
    public function testCommandServerConstructionStopsAtProcessBoundary(): void {
        Cli::$options=['php'=>'/fixture/php','port'=>'9090','host'=>'127.0.0.1','docroot'=>DOCROOT,'router'=>'/fixture/router.php'];
        \Oil\Command::init(['oil','server']);
        self::assertSame(['/fixture/php -S 127.0.0.1:9090 -t '.DOCROOT.' /fixture/router.php'],$GLOBALS['oilCoverageCommands']);
        self::assertContains('Listening on http://127.0.0.1:9090',Cli::$messages);
    }
    public function testCommandTestConstructionRespectsOptionsWithoutLaunchingPhpunit(): void {
        $autoload=APPPATH.'config/phpunit-autoload.php';file_put_contents($autoload,'<?php // controlled autoload');
        file_put_contents(APPPATH.'phpunit.xml','<phpunit/>');
        Config::load('oil',true);
        Config::set('oil.phpunit',['binary_path'=>'fixture-phpunit','autoload_path'=>$autoload]);
        Cli::$options=['group'=>'unit','exclude-group'=>'slow','testsuite'=>'app','debug'=>true,'coverage-html'=>'html','coverage-clover'=>'clover.xml','coverage-text'=>'text.txt','coverage-php'=>'raw.php','log-junit'=>'junit.xml','file'=>'Test.php'];
        $GLOBALS['oilCoverageStopProcess']=2;
        try{\Oil\Command::init(['oil','test']);self::fail('Process boundary must stop execution');}
        catch(OilCoverageProcessBoundary $error){self::assertStringStartsWith(' fixture-phpunit -c ',$error->getMessage());}
        self::assertSame('cd '.DOCROOT,$GLOBALS['oilCoverageCommands'][0]);
        self::assertSame(' fixture-phpunit -c "'.APPPATH.'phpunit.xml" --group unit --exclude-group slow --testsuite app --debug --coverage-html html --coverage-clover clover.xml --coverage-text=text.txt --coverage-php raw.php --log-junit junit.xml Test.php',$GLOBALS['oilCoverageCommands'][1]);
        self::assertContains('Tests Running...This may take a few moments.',Cli::$messages);
    }
    public function testExceptionRendererIncludesPreviousCauseAndHidesProductionTrace(): void {
        $cause=new RuntimeException('cause');$error=new RuntimeException('outer',17,$cause);
        (new ReflectionMethod(\Oil\Command::class,'print_exception'))->invoke(null,$error);
        self::assertStringContainsString('outer',implode("\n",Cli::$errors));
        self::assertStringContainsString('cause',implode("\n",Cli::$errors));
        self::assertContains('Previous exception: ',Cli::$errors);self::assertSame(2,Cli::$beeps);
        Fuel::$env=Fuel::PRODUCTION;Cli::$errors=[];Cli::$options=['speak'=>true];
        (new ReflectionMethod(\Oil\Command::class,'print_exception'))->invoke(null,new RuntimeException('production'));
        self::assertCount(1,Cli::$errors);self::assertCount(1,$GLOBALS['oilCoverageShell']);
    }
    public function testRefineInitializesTaskInvokesMethodAndListsPublicAlternatives(): void {
        file_put_contents(APPPATH.'tasks/lifecycle.php', '<?php namespace Fuel\\Tasks; class Lifecycle { public static $initialized=0; public static function _init(){self::$initialized++;} public function run($value){return "run:".$value;} public function help(){return "task help";} public function alternate(){return "alternate";} protected function hidden(){} }');
        \Oil\Refine::run('LIFECYCLE',['value']);
        self::assertSame(['run:value'],Cli::$messages);self::assertSame(1,\Fuel\Tasks\Lifecycle::$initialized);
        Cli::$messages=[];Cli::$options=['help'=>true];\Oil\Refine::run('lifecycle');
        self::assertSame(['task help'],Cli::$messages);self::assertSame(1,\Fuel\Tasks\Lifecycle::$initialized);
        Cli::$messages=[];Cli::$options=[];\Oil\Refine::run('lifecycle:missing');
        $text=implode("\n",Cli::$messages);self::assertStringContainsString('Lifecycle:alternate',$text);self::assertStringNotContainsString('hidden',$text);self::assertStringNotContainsString('Lifecycle:_init',$text);
    }
    public function testRefineDiscoversAppAndModuleTaskMethods(): void {
        mkdir(APPPATH.'modules/tools/tasks',0700,true);
        file_put_contents(APPPATH.'tasks/appdiscover.php','<?php namespace Fuel\\Tasks; class Appdiscover {public function run(){} public function custom(){} public function _hidden(){} }');
        file_put_contents(APPPATH.'modules/tools/tasks/moddiscover.php','<?php namespace Fuel\\Tasks; class Moddiscover {public function run(){} public function custom(){} }');
        Module::load('tools');\Oil\Refine::help();
        $text=implode("\n",Cli::$messages);
        self::assertStringContainsString('php oil refine appdiscover',$text);self::assertStringContainsString('appdiscover:custom',$text);self::assertStringContainsString('tools::moddiscover:custom',$text);self::assertStringNotContainsString('_hidden',$text);
    }
    public function testRefineModuleDispatchAndMissingModuleErrors(): void {
        mkdir(APPPATH.'modules/tools/tasks',0700,true);
        file_put_contents(APPPATH.'modules/tools/tasks/modulejob.php','<?php namespace Fuel\\Tasks; class Modulejob {public function run(){return "module executed";}}');
        \Oil\Command::init(['oil','refine','tools::modulejob']);self::assertContains('module executed',Cli::$messages);
        $this->expectException(\Oil\Exception::class);$this->expectExceptionMessage('does not exist');\Oil\Refine::run('missingmodule::job');
    }
    public static function generatorDispatchCases(): array {return [['views/orm',['dispatch','index']],['scaffold/orm',['dispatch_items','title:string']],['admin/orm',['dispatch_items','title:string']]];}
    #[DataProvider('generatorDispatchCases')]
    public function testCommandRoutesTemplateSubfoldersToRealGenerators(string $action,array $args): void {
        \Oil\Command::init(array_merge(['oil','generate',$action],$args));
        if($action==='views/orm')self::assertFileExists(APPPATH.'views/dispatch/index.php');
        else self::assertFileExists(APPPATH.'classes/model/dispatch/item.php');
    }
    public function testPackageCommandHelpAndRemovalStayInsideDisposablePackageDirectory(): void {
        \Oil\Command::init(['oil','package','install']);self::assertStringContainsString('Usage:',implode("\n",Cli::$messages));
        mkdir(PKGPATH.'removable');file_put_contents(PKGPATH.'removable/file.txt','fixture');
        \Oil\Command::init(['oil','package','uninstall','removable']);self::assertDirectoryDoesNotExist(PKGPATH.'removable');
    }
    public function testCommandFailureRendersItsExceptionBeforeExitBoundary(): void {
        $GLOBALS['oilCoverageStopBeep']=true;
        try{\Oil\Command::init(['oil','generate','config']);self::fail('Failure boundary must be reached');}
        catch(OilCoverageProcessBoundary $error){self::assertSame('error rendered',$error->getMessage());}
        self::assertStringContainsString('No config filename',implode("\n",Cli::$errors));
    }
    public function testRefineReportsWhenNoTasksCanBeDiscovered(): void {
        (new ReflectionProperty(Finder::class,'instance'))->setValue(null,Finder::forge([APPPATH]));
        \Oil\Refine::help();self::assertStringContainsString('(none found)',implode("\n",Cli::$messages));
    }
    public function testPhpunitPharDetectionAndCoreConfigurationFallback(): void {
        $bin=FUEL_TEST_TMP.'bin';mkdir($bin);file_put_contents($bin.'/coverage-phpunit','#!/usr/bin/env php' . "\n");putenv('PATH='.$bin);
        Config::load('oil',true);Config::set('oil.phpunit',['binary_path'=>'coverage-phpunit','autoload_path'=>__FILE__]);
        $GLOBALS['oilCoverageStopProcess']=2;
        try{\Oil\Command::init(['oil','test']);self::fail('Must stop at external process boundary');}
        catch(OilCoverageProcessBoundary $error){self::assertStringContainsString('coverage-phpunit -c "'.COREPATH.'phpunit.xml"',$error->getMessage());}
    }
    public function testConsoleHistoryAndExpressionClassificationWithoutStartingConsole(): void {
        $console=(new ReflectionClass(\Oil\Console::class))->newInstanceWithoutConstructor();
        $push=new ReflectionMethod($console,'push_history');$pop=new ReflectionMethod($console,'pop_history');
        for($i=0;$i<101;$i++)$push->invoke($console,'entry'.$i);
        $pop->invoke($console);$history=(new ReflectionProperty($console,'history'))->getValue($console);
        self::assertCount(98,$history);self::assertSame('entry2;',$history[0]);self::assertSame('entry99;',end($history));
        (new ReflectionMethod($console,'show_history'))->invoke($console);self::assertSame($history,Cli::$messages[0]);
        $immediate=new ReflectionMethod($console,'is_immediate');
        foreach(['1 + 2','true','strlen("x")',"'quoted value'",'2 === 2','"a\\nb"'] as $expression)self::assertTrue($immediate->invoke(null,$expression));
        foreach(['echo "text"','$value = 3','for (;;) {}','return 3','1;2'] as $statement)self::assertFalse($immediate->invoke(null,$statement));
        $GLOBALS['oilCoverageCompletion']='fixture';self::assertContains('strlen',\Oil\Console::tab_complete('',0,0));self::assertContains('oilCoverageCompletion',\Oil\Console::tab_complete('',0,0));
        self::assertNotSame('',(new ReflectionMethod(\Oil\Console::class,'build_date'))->invoke(null));
    }
    public function testPackageProtectedAndMissingUninstallValidation(): void {
        try{\Oil\Package::uninstall('oil');self::fail('Oil cannot uninstall itself');}catch(\Oil\Exception $error){self::assertStringContainsString('cannot be uninstalled',$error->getMessage());}
        $this->expectException(\Oil\Exception::class);$this->expectExceptionMessage('not installed');\Oil\Package::uninstall('absent');
    }
    public function testDirectCommandHelpDescribesSupportedCommands(): void {
        $this->expectOutputRegex('/php oil \[console\|generate\|package\|refine\|help\|server\|test\]/');\Oil\Command::help();
    }
    public function testMissingPhpunitCapabilityProducesInstallationGuidance(): void {
        Config::load('oil',true);Config::set('oil.phpunit',['binary_path'=>'missing-coverage-phpunit','autoload_path'=>__FILE__]);
        $GLOBALS['oilCoverageMissingClasses']=['PHPUnit_Framework_TestCase','PHPUnit\Framework\TestCase'];
        $GLOBALS['oilCoverageStopBeep']=true;
        try{\Oil\Command::init(['oil','test']);self::fail('Missing PHPUnit must be reported');}catch(OilCoverageProcessBoundary $error){self::assertSame('error rendered',$error->getMessage());}
        self::assertStringContainsString('PHPUnit does not appear to be installed',implode("\n",Cli::$errors));
    }
    public function testUnsupportedServerRuntimeReportsCapabilityRequirement(): void {
        define('Oil\PHP_VERSION','5.3.0');
        \Oil\Command::init(['oil','server']);
        self::assertContains('The PHP built-in webserver is only available on PHP 5.4+',Cli::$messages);
        self::assertArrayNotHasKey('oilCoverageCommands',$GLOBALS);
    }
}
