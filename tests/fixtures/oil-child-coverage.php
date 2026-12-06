<?php
error_reporting(E_ALL);
if($argv[4]==='coverage')xdebug_start_code_coverage(XDEBUG_CC_UNUSED);
$mode=$argv[1];$resultPath=$argv[2];$coveragePath=$argv[3];
register_shutdown_function(static function()use($resultPath,$coveragePath,$argv){
    $files=[];
    if(defined('PKGPATH'))foreach(glob(PKGPATH.'*/*') as $path)if(is_file($path))$files[substr($path,strlen(PKGPATH))]=file_get_contents($path);
    file_put_contents($resultPath,json_encode(['messages'=>class_exists('Cli',false)?Cli::$messages:[],'errors'=>class_exists('Cli',false)?Cli::$errors:[],'commands'=>$GLOBALS['oilCoverageCommands']??[],'exec'=>$GLOBALS['oilCoverageExec']??[],'files'=>$files,'inputs'=>class_exists('Cli',false)?Cli::$inputs:[],'readline'=>$GLOBALS['oilCoverageReadlineHistory']??[]],JSON_THROW_ON_ERROR));
    if($argv[4]==='coverage'){file_put_contents($coveragePath,serialize(xdebug_get_code_coverage()));xdebug_stop_code_coverage();}
});
require __DIR__.'/OilCoverageRuntime.php';OilCoverageRuntime::boot();
if($mode==='console' || $mode==='console-old' || $mode==='console-sentinel') {
    if($mode==='console-old'){define('Oil\PHP_VERSION_ID',80300);define('Oil\E_STRICT',2048);}
    Cli::$readline_support=$mode==='console';
    Cli::$inputs=['',':h','1 + 2','true','false','"hello"','array(1,2)','echo "printed"','throw new \\RuntimeException("fixture exception")','undefined_console_fixture_function()',':h',':q'];
    if($mode==='console-sentinel')Cli::$inputs=['return ($e = "fixture collision") ? $random_ret : null',':q'];
    ob_start();\Oil\Command::init(['oil','console']);
} elseif($mode==='exit-test') {
    Config::load('oil',true);Config::set('oil.phpunit',['binary_path'=>'fixture-phpunit','autoload_path'=>__FILE__]);
    \Oil\Command::init(['oil','test']);
} elseif($mode==='exit-error') {
    \Oil\Command::init(['oil','generate','config']);
} elseif($mode==='install-zip' || $mode==='install-git') {
    file_put_contents(APPPATH.'config/package.php','<?php return ["sources"=>["fixture.invalid"]];');
    $GLOBALS['oilCoveragePackageAvailable']=true;
    if($mode==='install-zip'){
        Cli::$options=['direct'=>true];$archive=FUEL_TEST_TMP.'package.zip';$zip=new ZipArchive;$zip->open($archive,ZipArchive::CREATE);$zip->addFromString('download-root/file.txt','installed fixture');$zip->close();$GLOBALS['oilCoverageArchive']=$archive;
    }else{
        $git=FUEL_TEST_TMP.'git';file_put_contents($git,'fixture executable');$GLOBALS['oilCoverageGitPath']=$git;
    }
    \Oil\Package::install('demo');
} elseif($mode==='help') {
    \Oil\Command::help();
}
