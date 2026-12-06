<?php
class Cli { public static array $options=[]; public static function option($name,$default=false){return self::$options[$name]??$default;} public static function set_option($name,$value){self::$options[$name]=$value;} }
