<?php
if (!class_exists('Env')) {
    class Env {
        private static $variables = [];

        public static function load($path) {
            if (!file_exists($path)) return;

            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) continue;

                list($name, $value) = explode('=', $line, 2);
                self::$variables[trim($name)] = trim($value, " \t\n\r\0\x0B\"'");
            }
        }

        public static function get($key, $default = null) {
            return isset(self::$variables[$key]) ? self::$variables[$key] : $default;
        }
    }
}
Env::load(__DIR__ . '/../../.env');
?>
