<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class OilGeneratorLifecycleCoverageTest extends TestCase
{
    protected function setUp(): void {require __DIR__.'/fixtures/OilCoverageRuntime.php';OilCoverageRuntime::boot();}
    public static function modelModes(): array {
        return [['orm',[],false],['orm-module',[],true],['crud',['crud'=>true,'created-at'=>true,'updated-at'=>'modified','mysql-timestamp'=>true],false],['crud-module',['crud'=>true,'no-properties'=>true],true],['soft',['soft-delete'=>true],false],['soft-module',['soft-delete'=>true,'deleted_at'=>true],true],['temporal',['temporal'=>true,'temporal-start'=>true,'temporal-end'=>true],false],['nested',['nestedset'=>true,'title'=>true,'tree-id'=>true,'left-id'=>true,'right-id'=>true,'read-only'=>'title,tree_id'],false],['minimal',['no-properties'=>true,'no-timestamp'=>true,'singular'=>true],false]];
    }
    #[DataProvider('modelModes')]
    public function testModelGeneratorsEmitSupportedModelConfiguration(string $mode,array $options,bool $module): void {
        Cli::$options=$options+['no-migration'=>true,'with-test'=>true];
        if($module){mkdir(APPPATH.'modules/tools/classes',0700,true);Cli::$options['module']='tools';}
        \Oil\Generate::model(['coverage_item','name:string[50]:default[untitled]','status:enum[a,b]'],false);
        $base=$module?APPPATH.'modules/tools/':APPPATH;
        $files=OilCoverageRuntime::files();$source=$files[$base.'classes/model/coverage/item.php'];
        self::assertNotEmpty(token_get_all($source,TOKEN_PARSE));
        self::assertStringContainsString('class Model_Coverage_Item extends ',$source);
        self::assertStringContainsString($options['singular']??false?'coverage_item':'coverage_items',$source);
        self::assertArrayHasKey($base.'tests/model/coverage_item.php',$files);
        if($module)self::assertStringContainsString('namespace Tools;',$source);
        if($options['soft-delete']??false)self::assertStringContainsString('Orm\\Model_Soft',$source);
        if($options['temporal']??false)self::assertStringContainsString('Orm\\Model_Temporal',$source);
        if($options['nestedset']??false)self::assertStringContainsString('Orm\\Model_Nestedset',$source);
        if($options['crud']??false)self::assertStringContainsString('Model_Crud',$source);
    }
    public function testModelGeneratesMigrationAndBuildsFiles(): void {
        \Oil\Generate::model(['book','title:string[100]']);
        self::assertFileExists(APPPATH.'classes/model/book.php');
        $migrations=glob(APPPATH.'migrations/*_create_books.php');self::assertCount(1,$migrations);
        $before=get_declared_classes();require $migrations[0];$created=array_values(array_diff(get_declared_classes(),$before));
        self::assertCount(1,$created);$migration=new $created[0];$migration->up();
        self::assertTrue(DBUtil::table_exists('books'));$migration->down();self::assertFalse(DBUtil::table_exists('books'));
    }
    public function testModuleAndPackageGenerationUsesSelectedTemporaryPaths(): void {
        $other=FUEL_TEST_TMP.'other-modules/';mkdir($other,0700,true);Config::set('module_paths',[APPPATH.'modules/',$other]);
        $GLOBALS['oilCoveragePrompt']=2;Cli::$options=['folders'=>'config,views'];
        \Oil\Generate::module(['coverage']);self::assertDirectoryExists($other.'coverage/classes');self::assertDirectoryExists($other.'coverage/views');self::assertCount(1,Cli::$prompts);
        OilCoverageRuntime::resetGenerator();Cli::$options=['vcs'=>true,'drivers'=>'alpha,beta'];
        \Oil\Generate::package(['coverage-tools']);
        self::assertFileExists(PKGPATH.'coveragetools/composer.json');
        self::assertSame('fuel/coveragetools',json_decode(file_get_contents(PKGPATH.'coveragetools/composer.json'),true)['name']);
        self::assertFileExists(PKGPATH.'coveragetools/classes/coveragetools/alpha.php');
        self::assertFileExists(PKGPATH.'coveragetools/classes/coveragetools/beta.php');
        OilCoverageRuntime::resetGenerator();Cli::$options=[];\Oil\Generate::package(['simple']);
        self::assertFileExists(PKGPATH.'simple/classes/simple.php');
        self::assertNotEmpty(token_get_all(file_get_contents(PKGPATH.'simple/classes/simple.php'),TOKEN_PARSE));
    }
    public function testConfigurationMergesExistingValuesAndWritesLoadedModule(): void {
        file_put_contents(APPPATH.'config/existing.php',"<?php return ['kept'=>'yes','changed'=>'old'];");
        Cli::$options=['overwrite'=>true];\Oil\Generate::config(['existing','changed:new','ignored']);
        self::assertSame(['kept'=>'yes','changed'=>'new'],require APPPATH.'config/existing.php');
        mkdir(APPPATH.'modules/tools/classes',0700,true);mkdir(APPPATH.'modules/tools/config');Module::load('tools');
        \Oil\Generate::config(['tools::coverage','key:value']);
        self::assertSame(['key'=>'value'],require APPPATH.'modules/tools/config/coverage.php');
    }
    public static function scaffoldModes(): array {return [['orm',false,false],['crud',false,true],['orm',true,true]];}
    #[DataProvider('scaffoldModes')]
    public function testActualScaffoldAndAdminTemplatesRenderCompleteArtifacts(string $subfolder,bool $admin,bool $custom): void {
        Cli::$options=['csrf'=>true,'mysql-timestamp'=>$custom];
        if($custom){
            $target=APPPATH.'views/'.($admin?'admin/orm/controllers':'scaffolding/'.$subfolder.'/views');mkdir($target,0700,true);
            file_put_contents($target.($admin?'/base.php':'/template.php'),'<?php // custom template fixture');
        }
        $class=$admin?\Oil\Generate_Admin::class:\Oil\Generate_Scaffold::class;
        $class::forge(['coverage_articles','title:string[50]','body:text'],$subfolder);
        $controller=APPPATH.'classes/controller/'.($admin?'admin/':'').'coverage/articles.php';
        self::assertFileExists($controller);self::assertFileExists(APPPATH.'classes/model/coverage/article.php');
        $source=file_get_contents($controller);self::assertStringContainsString('function action_create(',$source);self::assertStringContainsString('function action_delete(',$source);self::assertNotEmpty(token_get_all($source,TOKEN_PARSE));
        self::assertFileExists(APPPATH.'views/'.($admin?'admin/':'').'coverage/articles/_form.php');
        if($admin)self::assertFileExists(APPPATH.'views/admin/login.php');else self::assertFileExists(APPPATH.'views/template.php');
    }
    public function testMigrationActionsCreateAddDeleteRenameAndDropRealSchema(): void {
        $fields=\Oil\Generate::normalize_args(['title:string[50]']);
        [$up,$down]=\Oil\Generate_Migration_Actions::create([false,'coverage_rows'],$fields);
        eval($up);self::assertTrue(DBUtil::table_exists('coverage_rows'));
        Cli::$options=['no-standardisation'=>true];$extra=\Oil\Generate::normalize_args(['extra:string[20]']);
        [$add,$remove]=\Oil\Generate_Migration_Actions::add(['extra','coverage_rows'],$extra);
        eval($add);self::assertArrayHasKey('extra',DB::list_columns('coverage_rows'));eval($remove);self::assertArrayNotHasKey('extra',DB::list_columns('coverage_rows'));
        self::assertSame([$remove,$add],\Oil\Generate_Migration_Actions::delete(['extra','coverage_rows'],$extra));
        [$rename,$restore]=\Oil\Generate_Migration_Actions::rename_table(['coverage_rows','coverage_renamed'],[]);
        eval($rename);self::assertTrue(DBUtil::table_exists('coverage_renamed'));eval($restore);
        [$drop,$recreate]=\Oil\Generate_Migration_Actions::drop([false,'coverage_rows'],[]);
        eval($drop);self::assertFalse(DBUtil::table_exists('coverage_rows'));eval($recreate);self::assertTrue(DBUtil::table_exists('coverage_rows'));
        [$renameField,$restoreField]=\Oil\Generate_Migration_Actions::rename_field(['title','renamed_title','coverage_rows'],[]);
        self::assertStringContainsString("'name' => 'renamed_title'",$renameField);self::assertStringContainsString("'name' => 'title'",$restoreField);
    }
    public function testMigrationIndexMetadataProducesOrderedPrimaryAndSecondaryIndexes(): void {
        $index=static fn($column,$order,$primary,$ascending=true)=>['name'=>$primary?'PRIMARY':'coverage_index','column'=>$column,'order'=>$order,'primary'=>$primary,'ascending'=>$ascending,'unique'=>!$primary];
        $fields=['first'=>['data_type'=>'int','constraint'=>11,'indexes'=>[$index('first',2,true),$index('first',1,false,false)]],'second'=>['data_type'=>'int','constraint'=>0,'extra'=>'auto_increment','indexes'=>[$index('second',1,true),$index('second',2,false)]]];
        [$up,$down]=\Oil\Generate_Migration_Actions::create([false,'coverage_indexed'],$fields);
        self::assertStringContainsString("array('second', 'first')",$up);self::assertStringContainsString('CREATE UNIQUE INDEX coverage_index',$up);self::assertStringContainsString('DESC',$up);self::assertStringContainsString('DROP INDEX coverage_index',$down);
    }
    public static function invalidActions(): array {return [['create',[]],['drop',[]],['add',[]],['delete',[]],['rename_field',[]],['rename_table',[]],['drop',[false,'missing']],['rename_field',['old','new','missing']]];}
    #[DataProvider('invalidActions')]
    public function testMigrationActionValidationRejectsMissingArgumentsOrTables(string $action,array $subjects): void {
        $this->expectException(FuelException::class);\Oil\Generate_Migration_Actions::$action($subjects,[]);
    }
    public function testMigrationDuplicateSkipForceAndIncrement(): void {
        file_put_contents(APPPATH.'migrations/003_create_records.php','<?php // existing');
        file_put_contents(APPPATH.'migrations/004_create_records_other.php','<?php // unrelated');
        Cli::$options=['skip'=>true];\Oil\Generate::migration(['create_records','value:string'],false);self::assertSame([],\Oil\Generate::$create_files);
        Cli::$options=['force'=>true];\Oil\Generate::migration(['create_records','value:string'],false);self::assertArrayHasKey(APPPATH.'migrations/003_create_records.php',OilCoverageRuntime::files());
        OilCoverageRuntime::resetGenerator();Cli::$options=[];\Oil\Generate::migration(['create_records','value:string'],false);
        self::assertArrayHasKey(APPPATH.'migrations/005_create_records_2.php',OilCoverageRuntime::files());
    }
    public static function invalidGenerators(): array {
        return [['model',[],[]],['controller',[],[]],['model',['bad:name'],[]],['model',['empty'],['no-standardisation'=>true]],['model',['valid','name:string'],['module'=>'missing']],['controller',['valid'],['module'=>'missing']],['views',['valid'],'module'],['migration',[],[]],['migration',['create_valid','name:string'],['module'=>'missing']],['migration',['unknown_action'],[]],['module',[],[]],['task',[],[]],['task',['valid','1invalid'],[]],['task',['valid'],['module'=>'missing']],['config',['missingmodule::sample'],[]],['package',[],[]],['package',['sample'],['path'=>'/not/a/registered/path']]];
    }
    #[DataProvider('invalidGenerators')]
    public function testGeneratorsRejectInvalidArgumentsBeforeWritingFiles(string $method,array $args,array|string $options): void {
        Cli::$options=is_array($options)?$options:['module'=>'missing'];
        $this->expectException(Exception::class);
        if($method==='views')\Oil\Generate::views($args,'orm',false);else \Oil\Generate::$method($args);
    }
    public function testExistingModulesAndPackagesAreNotOverwritten(): void {
        mkdir(APPPATH.'modules/present');
        try{\Oil\Generate::module(['present']);self::fail('Existing module must fail');}catch(\Oil\Exception $error){self::assertStringContainsString('already exists',$error->getMessage());}
        mkdir(PKGPATH.'present');$this->expectException(Exception::class);\Oil\Generate::package(['present']);
    }
    public function testModuleControllerViewsAndDefaultTaskIncludeGeneratedTests(): void {
        mkdir(APPPATH.'modules/tools/classes',0700,true);Module::load('tools');
        Cli::$options=['module'=>'tools','with-test'=>true,'with-presenter'=>true,'crud'=>true];
        \Oil\Generate::controller(['reports','index']);
        self::assertFileExists(APPPATH.'modules/tools/classes/controller/reports.php');
        self::assertFileExists(APPPATH.'modules/tools/tests/controller/reports.php');
        self::assertFileExists(APPPATH.'modules/tools/tests/view/reports/index.php');
        OilCoverageRuntime::resetGenerator();Cli::$options=['module'=>'tools'];\Oil\Generate::task(['moduledefault']);
        self::assertFileExists(APPPATH.'modules/tools/tasks/moduledefault.php');self::assertStringContainsString('function index(',file_get_contents(APPPATH.'modules/tools/tasks/moduledefault.php'));
        OilCoverageRuntime::resetGenerator();\Oil\Generate::migration(['create_module_records','name:string']);
        self::assertCount(1,glob(APPPATH.'modules/tools/migrations/*_create_module_records.php'));
    }
    public function testEnumModelPropertyRetainsLiteralOptions(): void {
        Cli::$options=['no-migration'=>true];
        \Oil\Generate::model(['enum_item',['name'=>'status','data_type'=>'enum','constraint'=>'active,inactive','options'=>['active','inactive']]],false);
        $source=OilCoverageRuntime::files()[APPPATH.'classes/model/enum/item.php'];
        self::assertStringContainsString('"options" => array("active","inactive")',$source);self::assertNotEmpty(token_get_all($source,TOKEN_PARSE));
    }
    public function testMigrationRenameValidationRejectsExistingTargetAndMissingSource(): void {
        DBUtil::create_table('rename_rows',['existing'=>['type'=>'varchar','constraint'=>30]]);
        try{\Oil\Generate_Migration_Actions::rename_field(['absent','existing','rename_rows'],[]);self::fail('Existing target must fail');}catch(FuelException $error){self::assertStringContainsString('already exists',$error->getMessage());}
        $this->expectException(FuelException::class);$this->expectExceptionMessage('does not exist');\Oil\Generate_Migration_Actions::rename_field(['absent','new','rename_rows'],[]);
    }
    public function testMigrationGenerationRecognizesCompoundNamesAndActionSubjects(): void {
        DBUtil::create_table('coverage_rows',['original_name'=>['type'=>'varchar','constraint'=>40]]);
        foreach([['add_new_field_to_coverage_rows','new_field:string'],['delete_original_from_rows','original:string'],['rename_table_coverage_rows_to_archive_rows'],['rename_field_original_name_to_updated_name_in_coverage_rows'],['drop_coverage_rows']] as $args){
            OilCoverageRuntime::resetGenerator();Cli::$options=[];\Oil\Generate::migration($args,false);self::assertCount(1,\Oil\Generate::$create_files);self::assertNotEmpty(token_get_all((string)\Oil\Generate::$create_files[0]['contents'],TOKEN_PARSE));
        }
        Cli::$options=[];[$add,$remove]=\Oil\Generate_Migration_Actions::add(['column','rows'],['column'=>['data_type'=>'varchar','constraint'=>10]]);
        self::assertStringContainsString("add_fields('rows'",$add);self::assertStringContainsString("drop_fields('rows'",$remove);
    }
    public function testScaffoldAcceptsMetadataFieldsAndRejectsInvalidDefinitions(): void {
        Cli::$options=['no-timestamp'=>true];
        \Oil\Generate_Scaffold::forge(['metadata_rows',['name'=>'title','type'=>'varchar','data_type'=>'varchar','constraint'=>30],99],'orm');
        self::assertFileExists(APPPATH.'classes/model/metadata/row.php');
        OilCoverageRuntime::resetGenerator();
        try{\Oil\Generate_Scaffold::forge(['other','invalid'],'orm');self::fail('Invalid field must fail');}catch(\Oil\Exception $error){self::assertStringContainsString('field definition',$error->getMessage());}
        $this->expectException(\Oil\Exception::class);\Oil\Generate_Scaffold::forge(['other','title:string'],'missingtemplate');
    }
    public function testConfigurationWriteFailuresAreReportedWithoutPartialOutput(): void {
        rename(APPPATH.'config',APPPATH.'config-saved');
        try{\Oil\Generate::config(['missingdir','key:value']);self::fail('Missing config directory must fail');}catch(\Oil\Exception $error){self::assertStringContainsString('Invalid basepath',$error->getMessage());}finally{rename(APPPATH.'config-saved',APPPATH.'config');}
        $path=APPPATH.'config/readonly.php';file_put_contents($path,'<?php return [];');chmod($path,0400);Cli::$options=['overwrite'=>true];
        try{\Oil\Generate::config(['readonly','key:value']);self::fail('Readonly file must fail');}catch(\Oil\Exception $error){self::assertStringContainsString('could not be written',$error->getMessage());}finally{chmod($path,0600);}
    }
    public function testLegacyMigrationVersionHelperUpdatesCurrentConfiguration(): void {
        $method=new ReflectionMethod(\Oil\Generate::class,'_update_current_version');
        $method->invoke(null,7);\Oil\Generate::build();self::assertSame(['app'=>['default'=>0],'module'=>[],'package'=>[]],(require APPPATH.'config/migrations.php')['version']);
        file_put_contents(APPPATH.'config/migrations.php',"<?php return ['version' => 3, 'other' => 'preserved'];" );
        OilCoverageRuntime::resetGenerator();Cli::$options=['force'=>true];$method->invoke(null,12);\Oil\Generate::build();self::assertSame(['version'=>12,'other'=>'preserved'],require APPPATH.'config/migrations.php');
    }
    public function testModulesWithoutOptionalFoldersAndPackagesWithoutNamedDrivers(): void {
        Cli::$options=['folders'=>true];\Oil\Generate::module(['plain']);self::assertDirectoryExists(APPPATH.'modules/plain/classes');
        OilCoverageRuntime::resetGenerator();Cli::$options=['drivers'=>true];\Oil\Generate::package(['generic']);
        self::assertFileExists(PKGPATH.'generic/classes/generic/driver.php');self::assertFileExists(PKGPATH.'generic/bootstrap.php');
    }
    public function testConfigurationRequiresExplicitOverwriteForExistingFiles(): void {
        file_put_contents(APPPATH.'config/present.php','<?php return ["original"=>true];');
        $this->expectException(\Oil\Exception::class);$this->expectExceptionMessage('overwrite');\Oil\Generate::config(['present','changed:yes']);
    }
    public function testMigrationParsesSimpleAddSubjectsAndLegacyNamespaceFallback(): void {
        $GLOBALS['oilCoverageLegacyCore']=true;
        \Oil\Generate::migration(['add_email_to_users','email:string'],false);
        $source=(string)\Oil\Generate::$create_files[0]['contents'];
        self::assertStringContainsString('namespace Fuel\\Migrations;',$source);self::assertStringContainsString("add_fields('users'",$source);
        Cli::$options=[];$fields=\Oil\Generate::normalize_args(['title:!!!:string[20]']);self::assertSame('varchar',$fields['title']['data_type']);
    }
    public function testGeneratorBuildReportsFailedStreamWrites(): void {
        stream_wrapper_register('oilcoveragefailed',OilCoverageFailedWriteStream::class);
        \Oil\Generate::$create_files=[['path'=>'oilcoveragefailed://target','contents'=>'bytes','type'=>'file']];
        $this->expectException(\Oil\Exception::class);$this->expectExceptionMessage('Cannot write to file');\Oil\Generate::build();
    }
    public function testMigrationHelpersRejectMissingModulesAndConfigurationSources(): void {
        Cli::$options=['module'=>'missing'];
        try{(new ReflectionMethod(\Oil\Generate::class,'_find_migration_number'))->invoke(null);self::fail('Unknown module must fail');}catch(\Oil\Exception $error){self::assertStringContainsString('was not found',$error->getMessage());}
        $GLOBALS['oilCoverageMissingFiles']=[APPPATH.'config/migrations.php',COREPATH.'config/migrations.php'];
        $this->expectException(Exception::class);$this->expectExceptionMessage('core/config/migrations.php');(new ReflectionMethod(\Oil\Generate::class,'_update_current_version'))->invoke(null,5);
    }
}
