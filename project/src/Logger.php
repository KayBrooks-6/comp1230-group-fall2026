<?php

declare(strict_types=1);

namespace App;

final class Logger
{
    private const LOG_LEVEL = [
        'debug' =>  100,
        'info' => 200,
        'warning' => 300,
        'error' => 400,
    ];
    private readonly string $logFile;
    private readonly int $rank;

    public function __construct(string $logFile, string $logLevel = 'error')
    {
        $raw = strtolower(trim($logLevel));
        if (!isset(self::LOG_LEVEL[$raw])) {
            throw new SetupError("Invalid log level: {$logLevel}");
        }
        $dir = dirname($logFile);
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new SetupError("Unable to create log directory: {$dir}");
        }
        if ((file_exists($logFile) && !is_writable($logFile)) || (!file_exists($logFile) && !is_writable($dir))) {
            throw new SetupError("Log path is not writable: {$logFile}");
        }
        $this->logFile = $logFile;
        $this->rank = self::LOG_LEVEL[$raw];
    }
    public function log(string $level, string $requestId, string $event, array $context = []): void
    {
        $level = strtolower($level);
        if (!isset(self::LOG_LEVEL[$level]) || self::LOG_LEVEL[$level] < $this->rank) {
            return;
        }
        $encoded = json_encode($context);
        $jsonContext = ($encoded !== false && $encoded !== '') ? $encoded : '{}';
        $line = date('c') . "\t" . strtoupper($level) . "\t" . $requestId . "\t" . $event . "\t" . $jsonContext . "\n";

        if (@file_put_contents($this->logFile, $line, FILE_APPEND | LOCK_EX) === false) {
            error_log(trim($line));
        }
    }
}
