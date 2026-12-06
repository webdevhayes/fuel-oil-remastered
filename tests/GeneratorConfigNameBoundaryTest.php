<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class GeneratorConfigNameBoundaryTest extends TestCase {
 public static function names(): array {return [[[]],[['']],[['0']]];}
 #[DataProvider('names')]
 public function testMissingName(array $args): void {
 require_once dirname(__DIR__).'/classes/generate.php';
 require_once dirname(__DIR__).'/classes/exception.php';
 $this->expectException(\Oil\Exception::class);
 \Oil\Generate::config($args);
 }
}
