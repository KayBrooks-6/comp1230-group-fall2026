<?php

declare(strict_types=1);

namespace App;

use ErrorException;
use PDOException;
use Throwable;


final class ErrorHandler  {
 private bool $production = true;
 private bool $isApi = false;
 private string $requestId = '';
 private ?Logger $logger = null;

public function register(bool $isApi = false): void {
    $this->isApi = $isApi;
    $this->requestId = bin2hex(random_bytes(16));

    if (!headers_sent()) {
        header('X-Request-Id: ' . $this->requestId);
    }
    ob_start();

set_error_handler(
    static function (int $severity, string $message, string $file, int $line): bool {
        if ((error_reporting() & $severity) === 0) {
            return false;
        }
        throw new ErrorException($message, 0, $severity, $file, $line);
    }
);
    set_exception_handler([$this, 'handleException']);
    register_shutdown_function([$this, 'handleShutdown']);
}
public function setLogger(Logger $logger): void {
    $this->logger = $logger;
}
public function configure(bool $production): void {
    $this->production = $production;
}
public function requestId(): string {
    return $this->requestId;
}
public function handleException(Throwable $e): void {
    $status = match (true) {
        $e instanceof DatabaseUnavailable => 503,
        default => 500,
    };
    $ctx = [
        'class' => $e::class,
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ];
    if ($e instanceof PDOException) {
        $ctx += ['sqlstate' => $e->errorInfo[0] ?? null, 'driver_code' => $e->errorInfo[1] ?? null];
    }
    if ($prev = $e->getPrevious()) {
        $ctx['previous_class'] = $prev::class;
    }
    if (!$this->production || $e instanceof SetupError) {
        $ctx['message'] = $e->getMessage();
    }
    $this->writeLog('uncaught', $ctx, $e);
    $this->sendResponse($status, $e);
}
public function handleShutdown(): void {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        $this->writeLog('fatal', ['file' => $error['file'], 'line' => $error['line']]);
        $this->sendResponse(500);
    }
}
private function writeLog(string $event, array $ctx, ?Throwable $e = null): void {
          if ($this->logger !== null) {
             $this->logger->log('error', $this->requestId, $event, $ctx);
             return;
          }
            $class = (!$this->production && $e !== null) ? ' ' . $e::class : '';
            error_log($event . ' ' . $this->requestId . $class);
    }
    private function sendResponse(int $status, ?Throwable $e = null): void {
        if (!headers_sent()) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($status);
        header('X-Request-Id: ' . $this->requestId);
        header('Content-Type: ' . ($this->isApi ? 'application/json' : 'text/html') . '; charset=utf-8');

        $dev = !$this->production && $e !== null;
        $pub = $status === 503
        ? 'Study Group Finder is not available at the moment.'
        : 'Something went wrong on our side.';
        $esc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

        echo match (true) {
            $this->isApi => json_encode(['error' => ['message' => $dev ? $e->getMessage() : $pub]]) ?: '{}',
            $dev => '<h1>Error ' . $status . '</h1><p>' . $esc($e::class . ': ' . $e->getMessage()) . '</p>',
            default => '<p>' . $esc($pub) . '</p><p>If report problem, quote code: ' . $esc($this->requestId) . '</p>',
        };
    }
    exit;
    }
}
?>