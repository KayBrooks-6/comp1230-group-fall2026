<?php

namespace App;

use LogicException;
use RuntimeException;

final class SetupError extends RuntimeException {}

final class Config
{
    private const FILES = ['development' => 'config/development.ini', 'production' => 'config/production.ini'];

    // Every key the app reads, and its type after INI_SCANNER_TYPED.
    private const KEYS = [
        'database.host'     => 'string',
        'database.name'     => 'string',
        'database.user'     => 'string',
        'database.password' => 'string',
        'errors.mode'       => 'string',
        'errors.log_file'   => 'string',
        'errors.log_level'  => 'string',
        'app.host'          => 'string',
        'app.https'         => 'bool',
    ];

    private function __construct(private string $environment, private array $values) {}

    public static function load(string $root): self
    {
        // 1. The environment: one word, nothing else (spaces and a newline are trimmed).
        $env = @file_get_contents($root . '/config/environment');
        $env = $env === false ? '' : trim($env);
        if (!isset(self::FILES[$env])) {
            throw new SetupError('config/environment must hold development or production');
        }
        $name = self::FILES[$env];

        // 2. The settings file. @: PHP's own message for a bad line can quote
        //    the line, and the line can hold the password.
        $ini = is_readable($root . '/' . $name) ? @parse_ini_file($root . '/' . $name, true, INI_SCANNER_TYPED) : false;
        if (!is_array($ini)) {
            throw new SetupError("$name is missing, cannot be read, or is not a valid INI file");
        }

        // 3. Part A, task 1: copy every required key into $values, checked.
        $values = [];
        foreach (self::KEYS as $key => $type) {
            [$section, $field] = explode('.', $key);
            $value = $ini[$section][$field] ?? null;
            if (get_debug_type($value) !== $type) {
                $what = $type === 'bool' ? 'true or false' : 'text in "quotes"';
                throw new SetupError("$name: $key is missing or is not $what");
            }
            $values[$key] = $value;
        }

        // 4. GIVEN. The values that must be one of a few.
        if (!in_array($values['errors.mode'], ['development', 'production'], true)) {
            throw new SetupError("$name: errors.mode must be development or production");
        }
        if (!in_array($values['errors.log_level'], ['debug', 'info', 'warning', 'error'], true)) {
            throw new SetupError("$name: errors.log_level must be debug, info, warning or error");
        }
        if (!preg_match('/^[A-Za-z0-9_-]+\.log$/', $values['errors.log_file'])) {
            throw new SetupError("$name: errors.log_file must be a file name such as app.log");
        }
        $values['errors.log_file'] = $root . '/logs/' . $values['errors.log_file'];
        if (!preg_match('/^[A-Za-z0-9.-]+(:\d+)?$/', $values['app.host'])) {
            throw new SetupError("$name: app.host must be a host name, such as books.example.com");
        }

        // 5. Part A, task 2: the production safety rules.
        if ($env === 'production') {
            if ($values['errors.mode'] !== 'production') {
                throw new SetupError("$name: errors.mode must be production in production");
            }
            if ($values['app.https'] !== true) {
                throw new SetupError("$name: app.https must be true in production");
            }
        }

        return new self($env, $values);
    }

    public function environment(): string
    {
        return $this->environment;
    }

    public function get(string $key): mixed
    {
        if (!array_key_exists($key, $this->values)) {
            throw new LogicException("Config::get(): there is no setting $key");
        }

        return $this->values[$key];
    }
}