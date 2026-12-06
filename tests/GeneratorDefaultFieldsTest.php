<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
final class GeneratorDefaultFieldsTest extends TestCase {
 #[RunInSeparateProcess]
 #[PreserveGlobalState(false)]
 public function testDefaultConstraints(): void {require __DIR__.'/fixtures/cli-options.php';require_once dirname(__DIR__).'/classes/generate.php';$f=\Oil\Generate::normalize_args(['name:string','amount:decimal','quantity:integer']);self::assertEquals(255,$f['name']['constraint']);self::assertSame('10,2',$f['amount']['constraint']);self::assertEquals(11,$f['quantity']['constraint']);}
}
