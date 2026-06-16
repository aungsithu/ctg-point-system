<?php
/**
 * HEAT Points System - Front Controller
 * The ONLY publicly accessible PHP file.
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/App');
define('CONFIG_PATH', BASE_PATH . '/Config');
define('VIEWS_PATH', BASE_PATH . '/Resources/Views');
define('STORAGE_PATH', BASE_PATH . '/Storage');

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/error.log');

// Bootstrap
require_once BASE_PATH . '/App/Core/Autoloader.php';
require_once BASE_PATH . '/App/Core/helpers.php';

\App\Core\Autoloader::register();

// Load config
$config = require CONFIG_PATH . '/app.php';
$dbConfig = require CONFIG_PATH . '/database.php';

// Set timezone (Asia/Bangkok by default, configurable in Config/app.php)
date_default_timezone_set($config['timezone'] ?? 'Asia/Bangkok');

// Start session
\App\Core\Session::start($config['session']);

// Init DB
\App\Core\Database::init($dbConfig);

// Load routes
$router = new \App\Core\Router();
require BASE_PATH . '/Routes/web.php';

// Dispatch
try {
    $router->dispatch();
} catch (\Throwable $e) {
    error_log($e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    if ($config['debug']) {
        echo '<pre style="padding:20px;background:#fee;color:#900;">';
        echo htmlspecialchars($e->getMessage() . "\n\n" . $e->getTraceAsString());
        echo '</pre>';
    } else {
        echo '<h1>500 - Server Error</h1><p>Something went wrong.</p>';
    }
}
