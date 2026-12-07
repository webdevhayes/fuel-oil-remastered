<?php
namespace Oil {
    function fopen($path,$mode,...$args) {
        if(str_starts_with($path,'http://')){$GLOBALS['oilCoverageNetworkProbes'][]=$path;return ($GLOBALS['oilCoveragePackageAvailable']??false)?\fopen('php://memory','r+'):false;}
        return \fopen($path,$mode,...$args);
    }
    function copy($source,$destination,...$args) {
        if(str_starts_with($source,'http://'))return isset($GLOBALS['oilCoverageArchive'])?\copy($GLOBALS['oilCoverageArchive'],$destination):false;
        return \copy($source,$destination,...$args);
    }
    function exec($command,&$output=null,&$status=null) {
        $GLOBALS['oilCoverageExec'][]=$command;$status=0;
        $output=str_starts_with($command,'which ')?[$GLOBALS['oilCoverageGitPath']??'missing-fixture-git']:[$GLOBALS['oilCoverageGitVersion']??'git version 2.0.fixture'];
        return end($output);
    }
    function phpinfo($flags) {if(array_key_exists('oilCoveragePhpinfo',$GLOBALS)){echo $GLOBALS['oilCoveragePhpinfo'];return true;}return \phpinfo($flags);}
    function readline_completion_function($callback){$GLOBALS['oilCoverageCompletionCallback']=$callback;return true;}
    function readline_add_history($line){$GLOBALS['oilCoverageReadlineHistory'][]=$line;return true;}
    function is_file($path) { return in_array($path,$GLOBALS['oilCoverageMissingFiles']??[],true)?false:\is_file($path); }
    function class_exists($class,$autoload=true) { if(in_array($class,$GLOBALS['oilCoverageMissingClasses']??[],true))return false;return ($GLOBALS['oilCoverageLegacyCore']??false) && $class==='\Migrate_Namespace'?false:\class_exists($class,$autoload); }
    function passthru($command,&$status=null) {
        $GLOBALS['oilCoverageCommands'][]=$command;$status=0;
        if (($GLOBALS['oilCoverageStopProcess'] ?? false) and count($GLOBALS['oilCoverageCommands']) >= (int) $GLOBALS['oilCoverageStopProcess']) throw new \OilCoverageProcessBoundary($command);
    }
    function shell_exec($command) { $GLOBALS['oilCoverageShell'][]=$command;return ''; }
}
namespace {
    final class OilCoverageFailedWriteStream {
        public $context;
        public function stream_open($path,$mode,$options,&$opened_path){return true;}
        public function stream_write($data){return false;}
        public function stream_close(){}
        public function stream_stat(){return [];}
    }
    final class Errorhandler { public static function exception_handler($error){throw $error;} }
    final class OilCoverageProcessBoundary extends \Error {}
    final class Cli {
        public static bool $readline_support=false;
        public static array $inputs=[];
        public static function input($prompt){if(!self::$inputs)throw new \RuntimeException('Console consumed all fixture inputs');return array_shift(self::$inputs);}
        public static array $options=[];
        public static array $messages=[];
        public static array $errors=[];
        public static array $prompts=[];
        public static int $beeps=0;
        public static function option($key,$default=null){return self::$options[$key]??$default;}
        public static function set_option($key,$value){self::$options[$key]=$value;}
        public static function write($text,...$args){self::$messages[]=$text;}
        public static function error($text,...$args){self::$errors[]=$text;}
        public static function color($text,...$args){return $text;}
        public static function beep(){self::$beeps++;if($GLOBALS['oilCoverageStopBeep']??false)throw new \OilCoverageProcessBoundary('error rendered');}
        public static function prompt($text,$options=null){self::$prompts[]=[$text,$options];return $GLOBALS['oilCoveragePrompt']??1;}
    }
    final class OilCoverageRuntime {
        public static function boot(): void {
            $core=rtrim(getenv('FUEL_CORE_CHECKOUT')?:dirname(__DIR__,3).'/fuel-core-remastered','/\\').DIRECTORY_SEPARATOR;
            $root=sys_get_temp_dir().DIRECTORY_SEPARATOR.'oil-lifecycle-'.bin2hex(random_bytes(8)).DIRECTORY_SEPARATOR;
            define('DS',DIRECTORY_SEPARATOR);define('CRLF',"\r\n");define('COREPATH',$core);
            define('APPPATH',$root.'app'.DS);define('PKGPATH',$root.'packages'.DS);define('DOCROOT',$root.'public'.DS);
            define('VENDORPATH',COREPATH.'vendor'.DS);define('MBSTRING',extension_loaded('mbstring'));
            define('FUEL_START_TIME',microtime(true));define('FUEL_START_MEM',memory_get_usage());define('FUEL_TEST_TMP',$root);
            foreach ([APPPATH.'config',APPPATH.'migrations',APPPATH.'tasks',APPPATH.'views',APPPATH.'modules',APPPATH.'cache',APPPATH.'logs',APPPATH.'tmp',PKGPATH,DOCROOT] as $dir) mkdir($dir,0700,true);
            register_shutdown_function(static function()use($root){
                $files=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::CHILD_FIRST);
                foreach($files as $file)$file->isDir()&&!$file->isLink()?rmdir($file->getPathname()):unlink($file->getPathname());
                rmdir($root);
            });
            require_once VENDORPATH.'autoload.php';require_once COREPATH.'classes/autoloader.php';
            class_alias('Fuel\\Core\\Autoloader','Autoloader');require_once COREPATH.'base.php';require_once COREPATH.'bootstrap_autoload.php';
            setup_autoloader();\Autoloader::register();
            \Fuel::$is_test=true;\Fuel::$is_cli=true;\Fuel::$env=\Fuel::TEST;\Fuel::$encoding='UTF-8';date_default_timezone_set('UTC');
            \Config::load(require COREPATH.'config/config.php');
            \Config::set('module_paths',[APPPATH.'modules'.DS]);\Config::set('package_paths',[PKGPATH]);
            \Config::set('cache_dir',APPPATH.'cache'.DS);\Config::set('log_path',APPPATH.'logs'.DS);\Config::set('temp_dir',APPPATH.'tmp'.DS);
            \Config::set('log_threshold',0);
            \Config::set('security.output_filter',[]);
            \Config::set('security.auto_filter_output',false);
            \Package::load('oil',dirname(__DIR__,2).DS);
            \Config::load('db',true);
            \Config::set('db.active','coverage');
            $db=['type'=>'pdo','connection'=>['dsn'=>'sqlite::memory:'],'charset'=>'UTF-8','table_prefix'=>''];
            \Config::set('db.coverage',$db);\Database_Connection::instance('coverage',$db);
        }
        public static function resetGenerator(): void { \Oil\Generate::$create_files=[];\Oil\Generate::$create_folders=[]; }
        public static function files(): array {return array_column(\Oil\Generate::$create_files,'contents','path');}
    }
}
