<?php
// bootstrap.php
declare(strict_types=1); 

use App\ErrorHandler;
use App\Logger;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$vendorAutoload = __DIR__ . '/vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require_once $vendorAutoload;
}

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/csrf.php';
require_once __DIR__ . '/lib/json.php';
require_once __DIR__ . '/lib/db.php';

$cfg = config();
$isProduction = $cfg->get('errors.mode') === 'production';

$errorHandler = new ErrorHandler();
$errorHandler->register((bool) ($isApi ?? false));

$logFile = (string) ($cfg->get('errors.log_file') ?: 'app.log');
if (!str_starts_with($logFile, '/') && !preg_match('/^[A-Za-z]:[\\\\\/]/', $logFile)) {
    $logFile = __DIR__ . '/' . ltrim($logFile, '/');
}

$logger = new Logger($logFile);
$errorHandler->setLogger($logger);
$errorHandler->configure($isProduction);

$pdo = db();

requireCsrf();