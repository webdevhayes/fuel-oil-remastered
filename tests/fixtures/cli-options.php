<?php
class Cli { public static function option($name,$default=false) { return $name==='crud' ? true : $default; } }
