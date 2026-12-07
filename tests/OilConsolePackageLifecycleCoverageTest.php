<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Runner\CodeCoverage;
use SebastianBergmann\CodeCoverage\Data\RawCodeCoverageData;
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class OilConsolePackageLifecycleCoverageTest extends TestCase
{
    protected function setUp(): void {require __DIR__.'/fixtures/OilCoverageRuntime.php';OilCoverageRuntime::boot();}
    private function child(string $mode,int $expectedExit=0): array {
        $resultPath=FUEL_TEST_TMP.'child-'.bin2hex(random_bytes(4)).'.json';$coveragePath=$resultPath.'.coverage';$active=CodeCoverage::instance()->isActive();
        $process=proc_open([PHP_BINARY,'-d','pcov.enabled=0','-d','display_errors=stderr',__DIR__.'/fixtures/oil-child-coverage.php',$mode,$resultPath,$coveragePath,$active?'coverage':'plain'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($process);$stdout=stream_get_contents($pipes[1]);$stderr=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        self::assertSame($expectedExit,proc_close($process),$stderr);self::assertSame('',$stderr);
        $state=json_decode(file_get_contents($resultPath),true,512,JSON_THROW_ON_ERROR);
        if($active){$raw=unserialize(file_get_contents($coveragePath),['allowed_classes'=>false]);self::assertIsArray($raw);CodeCoverage::instance()->codeCoverage()->append(RawCodeCoverageData::fromLineCoverage($raw),self::class.'::'.$mode);}
        return [$stdout,$state];
    }
    public static function consoleModes(): array {return [['console'],['console-old']];}
    #[DataProvider('consoleModes')]
    public function testConsoleEvaluatesOnlyQueuedFixturesAndExitsWithoutInteractiveInput(string $mode): void {
        [$output,$state]=$this->child($mode);
        self::assertStringContainsString("3\ntrue\nfalse\nhello\n",$output);self::assertStringContainsString('printed',$output);self::assertStringContainsString('Array',$output);self::assertSame([],$state['inputs']);
        self::assertStringContainsString('fixture exception',implode("\n",$state['errors']));self::assertStringContainsString('undefined_console_fixture_function',implode("\n",$state['errors']));
        if($mode==='console')self::assertContains('1 + 2',$state['readline']);else self::assertSame([],$state['readline']);
    }
    public function testActualCommandSuccessExitReturnsTransportStatus(): void {
        [$output,$state]=$this->child('exit-test');self::assertCount(2,$state['commands']);self::assertStringContainsString('fixture-phpunit -c',$state['commands'][1]);self::assertContains('Tests Running...This may take a few moments.',$state['messages']);
    }
    public function testActualCommandFailureExitPrintsActionableException(): void {
        [$output,$state]=$this->child('exit-error',1);self::assertStringContainsString('No config filename',implode("\n",$state['errors']));
    }
    public function testActualDirectPackageInstallExtractsOnlyLocalArchiveAndExits(): void {
        [$output,$state]=$this->child('install-zip');self::assertSame(['fuel-demo/file.txt'=>'installed fixture'],$state['files']);self::assertSame([],$state['commands']);
    }
    public function testActualGitPackageInstallBuildsCommandsWithoutLaunchingGit(): void {
        [$output,$state]=$this->child('install-git');self::assertCount(2,$state['commands']);self::assertStringContainsString(' clone git://github.com/fuel-packages/fuel-demo.git ',$state['commands'][0]);self::assertStringContainsString(' add ',$state['commands'][1]);self::assertSame([],$state['files']);
    }
    public function testHelpOutputUsesActualChildCoverageMapping(): void {
        [$output,$state]=$this->child('help');
        $expected=<<<'HELP'

Usage:
  php oil [console|generate|package|refine|help|server|test]

Runtime options:
  -f, [--force]    # Overwrite files that already exist
  -s, [--skip]     # Skip files that already exist
  -q, [--quiet]    # Supress status output
  -t, [--speak]    # Speak errors in a robot voice

Description:
  The 'oil' command can be used in several ways to facilitate quick development, help with
  testing your application and for running Tasks.

Environment:
  If you want to specify a specific environment oil has to run in, overload the environment
  variable on the commandline: FUEL_ENV=staging php oil <commands>

More information:
  You can pass the parameter "help" to each of the defined command to get information
  about that specific command: php oil package help

Documentation:
  https://docs.fuelphp.com/packages/oil/intro.html

HELP;
        self::assertSame($expected,$output);
    }
    public function testPackageInstallRejectsAlreadyInstalledAndUnavailablePackages(): void {
        file_put_contents(APPPATH.'config/package.php','<?php return ["sources"=>["fixture.invalid"]];');mkdir(PKGPATH.'already');
        try{\Oil\Package::install('already');self::fail('Must reject installed package');}catch(\Oil\Exception $error){self::assertStringContainsString('already installed',$error->getMessage());}
        try{\Oil\Package::install('missing');self::fail('Unavailable package must fail');}catch(\Oil\Exception $error){self::assertStringContainsString('Could not find package',$error->getMessage());}
        self::assertSame(['http://github.com/fuel-packages/fuel-missing/zipball/master','http://github.com/fuel-packages/missing/zipball/master','http://fixture.invalid/fuel-missing/zipball/master','http://fixture.invalid/missing/zipball/master'],$GLOBALS['oilCoverageNetworkProbes']);
    }
    public function testPackageZipRejectsNoDirectoryAndReportsUnavailableArchive(): void {
        $archive=FUEL_TEST_TMP.'nodirectory.zip';$zip=new ZipArchive;$zip->open($archive,ZipArchive::CREATE);$zip->addFromString('only-file.txt','fixture');$zip->close();$GLOBALS['oilCoverageArchive']=$archive;
        $method=new ReflectionMethod(\Oil\Package::class,'_download_package_zip');
        try{$method->invoke(null,'http://fixture.invalid/archive.zip','no-directory','master');self::fail('Zip without directory must fail');}catch(FuelException $error){self::assertStringContainsString('install directory',$error->getMessage());}
        unset($GLOBALS['oilCoverageArchive']);$method->invoke(null,'http://fixture.invalid/missing.zip','unavailable','master');self::assertContains('Package could not be found',Cli::$messages);
    }
    public function testGitDetectionDistinguishesUnavailableVersion(): void {
        $GLOBALS['oilCoverageGitVersion']='not git';self::assertFalse((new ReflectionMethod(\Oil\Package::class,'_use_git'))->invoke(null));
    }
    public function testConsoleBuildDateFallsBackWhenRuntimeHasNoBuildMetadata(): void {
        $GLOBALS['oilCoveragePhpinfo']='PHP fixture without build date';self::assertSame('???',(new ReflectionMethod(\Oil\Console::class,'build_date'))->invoke(null));
    }
    public function testConsoleSentinelCollisionKeepsActionableFallbackWithoutFatalError(): void {
        [$output,$state]=$this->child('console-sentinel');
        self::assertStringContainsString('fixture collision',implode("\n",$state['errors']));
        self::assertSame([],$state['inputs']);
    }
}
