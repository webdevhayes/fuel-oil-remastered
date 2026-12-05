<?php
use PHPUnit\Framework\TestCase;
require_once dirname(__DIR__).'/classes/exception.php';
final class ExceptionCoverageTest extends TestCase {
 public function testExceptionPreservesCause(): void {
  $cause = new RuntimeException('cause');
  $error = new \Oil\Exception('generation failed',17,$cause);
  self::assertSame('generation failed',$error->getMessage());
  self::assertSame(17,$error->getCode());
  self::assertSame($cause,$error->getPrevious());
 }
}
