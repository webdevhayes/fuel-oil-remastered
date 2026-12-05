<?php
use PHPUnit\Framework\TestCase;
require_once dirname(__DIR__).'/classes/command.php';
final class CommandCoverageTest extends TestCase {
 public function testHelpDocumentsCommands(): void {
  $this->expectOutputRegex('/Usage:.*console.*generate.*package.*refine.*server.*test/s');
  \Oil\Command::help();
 }
 public function testFlagsAreRemovedAndArgumentsTrimmed(): void {
  $method = new ReflectionMethod(\Oil\Command::class,'_clear_args');
  self::assertSame([0=>'oil',2=>'generate',4=>'model'], $method->invoke(null,['oil','--force',' generate ','-q',' model ']));
  self::assertSame([], $method->invoke(null,[]));
  self::assertSame([], $method->invoke(null,['-q','--force']));
 }
}
