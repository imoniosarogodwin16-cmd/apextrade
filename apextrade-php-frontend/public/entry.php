<?php
/**
 * ApexTrade Emergency Entry Point
 * 
 * This file bypasses potential .env loading issues and serves as a fallback router.
 * Use this if index.php doesn't work: https://osas.infinityfree.me/entry.php?path=/dashboard
 */

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Define paths
define('APP_ROOT', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);

// Manual environment setup for InfinityFree
$_ENV = [
    'APP_NAME' => 'ApexTrade',
    'APP_ENV' => 'production',
    'APP_DEBUG' => false,
    'APP_URL' => 'https://osas.infinityfree.me',
    'API_BASE_URL' => 'https://osas.infinityfree.me',
    
    'DB_HOST' => 'sql312.infinityfree.com',
    'DB_PORT' => '3306',
    'DB_DATABASE' => 'if0_42225296_osas',
    'DB_USERNAME' => 'if0_42225296',
    'DB_PASSWORD' => 'Igo6XMdVPRwYI3',
    
    'SESSION_LIFETIME' => '7200',
    'SESSION_SECURE' => 'false',
    'SESSION_HTTPONLY' => 'true',
    'SESSION_SAMESITE' => 'Strict',
    
    'SSL_VERIFY' => 'false',
    'TOKEN_EXPIRES_DAYS' => '30',
    'LOG_LEVEL' => 'error',
];

// Try to load from .env if it exists
$envFile = APP_ROOT . '/.env';
if (file_exists($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        
        if (preg_match('/^["\'](.*)["\']\s*$/', $value, $m)) {
            $value = $m[1];
        }
        
        $_ENV[$key] = $value;
    }
}

// Set environment variables globally
foreach ($_ENV as $key => $value) {
    putenv("$key=$value");
}

// Load autoloader
if (file_exists(APP_ROOT . '/src/autoload.php')) {
    require_once APP_ROOT . '/src/autoload.php';
}

// Load config
if (file_exists(APP_ROOT . '/config/config.php')) {
    require_once APP_ROOT . '/config/config.php';
}

// Load core helpers
if (file_exists(APP_ROOT . '/src/Helpers/functions.php')) {
    require_once APP_ROOT . '/src/Helpers/functions.php';
}

try {
    // Make core classes globally accessible
    class_alias('App\Core\Csrf', 'Csrf');
    class_alias('App\Core\View', 'View');
    class_alias('App\Core\Session', 'Session');
    class_alias('App\Core\Router', 'Router');
    class_alias('App\Core\ApiClient', 'ApiClient');
    
    use App\Controllers\AuthController;
    use App\Controllers\DashboardController;
    use App\Controllers\TradersController;
    use App\Controllers\PortfolioController;
    use App\Controllers\MarketsController;
    use App\Controllers\WalletController;
    use App\Controllers\InvestmentController;
    use App\Controllers\KycController;
    use App\Controllers\SecurityController;
    use App\Controllers\AdminController;
    use App\Controllers\Api\TradersApiController;
    use App\Middleware\SecurityHeadersMiddleware;
    use App\Middleware\CsrfMiddleware;
    use App\Middleware\AuthMiddleware;
    use App\Core\ApiClient;
    use App\Core\Router;
    use App\Core\Session;
    
    // Start session
    Session::start();
    
    // Apply security headers
    SecurityHeadersMiddleware::handle();
    
    // Apply CSRF middleware
    CsrfMiddleware::handle();
    
    // Initialize API client
    $apiBaseUrl = getenv('API_BASE_URL') ?: 'https://osas.infinityfree.me';
    $api = new ApiClient($apiBaseUrl);
    
    // Initialize router
    $router = new Router();
    
    // ============ ROUTES ============
    
    // Landing pages
    $router->get('/', function() use ($api) {
        if (Session::isAuthenticated()) {
            header('Location: /dashboard');
            exit;
        }
        header('Content-Type: text/html');
        readfile(PUBLIC_PATH . '/index.html');
    });
    
    $router->get('/index.html', function() {
        header('Content-Type: text/html');
        readfile(PUBLIC_PATH . '/index.html');
    });
    
    $router->get('/features.html', function() {
        header('Content-Type: text/html');
        readfile(PUBLIC_PATH . '/features.html');
    });
    
    $router->get('/platform.html', function() {
        header('Content-Type: text/html');
        readfile(PUBLIC_PATH . '/platform.html');
    });
    
    $router->get('/pricing.html', function() {
        header('Content-Type: text/html');
        readfile(PUBLIC_PATH . '/pricing.html');
    });
    
    // Auth routes
    $router->get('/login', function() use ($api) {
        $controller = new AuthController($api);
        return $controller->showLogin();
    });
    
    $router->post('/login', function() use ($api) {
        $controller = new AuthController($api);
        return $controller->login();
    });
    
    $router->get('/register', function() use ($api) {
        $controller = new AuthController($api);
        return $controller->showRegister();
    });
    
    $router->post('/register', function() use ($api) {
        $controller = new AuthController($api);
        return $controller->register();
    });
    
    $router->post('/logout', function() use ($api) {
        $controller = new AuthController($api);
        return $controller->logout();
    });
    
    // Dashboard
    $router->get('/dashboard', function() use ($api) {
        $controller = new DashboardController($api);
        return $controller->index();
    });
    
    // Traders
    $router->get('/traders', function() use ($api) {
        $controller = new TradersController($api);
        return $controller->index();
    });
    
    $router->get('/traders/{id}', function($id) use ($api) {
        $controller = new TradersController($api);
        return $controller->show($id);
    });
    
    // API Routes
    $router->get('/api/v1/traders', function() {
        $controller = new TradersApiController();
        return $controller->index();
    });
    
    $router->get('/api/v1/traders/{id}', function($id) {
        $controller = new TradersApiController();
        return $controller->show($id);
    });
    
    // Portfolio
    $router->get('/portfolio', function() use ($api) {
        $controller = new PortfolioController($api);
        return $controller->index();
    });
    
    $router->post('/portfolio/copy', function() use ($api) {
        $controller = new PortfolioController($api);
        return $controller->copyTrader();
    });
    
    $router->post('/portfolio/stop/{copyId}', function($copyId) use ($api) {
        $controller = new PortfolioController($api);
        return $controller->stopCopying($copyId);
    });
    
    // Admin routes (with permission check)
    $checkAdmin = function() {
        AuthMiddleware::handle();
        if (!(Session::get('user')['is_admin'] ?? false)) {
            Session::flash('error', 'You do not have permission to access this area');
            header('Location: /dashboard');
            exit;
        }
    };
    
    $router->get('/admin', function() use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->index();
    });
    
    $router->get('/admin/users', function() use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->users();
    });
    
    $router->get('/admin/users/{id}', function($id) use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->userDetail($id);
    });
    
    $router->post('/admin/users/{id}/suspend', function($id) use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->suspendUser($id);
    });
    
    $router->post('/admin/users/{id}/ban', function($id) use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->banUser($id);
    });
    
    $router->post('/admin/users/{id}/reactivate', function($id) use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->reactivateUser($id);
    });
    
    $router->get('/admin/deposits', function() use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->deposits();
    });
    
    $router->get('/admin/deposits/{id}', function($id) use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->depositDetail($id);
    });
    
    $router->post('/admin/deposits/{id}/approve', function($id) use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->approveDeposit($id);
    });
    
    $router->post('/admin/deposits/{id}/reject', function($id) use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->rejectDeposit($id);
    });
    
    $router->get('/admin/withdrawals', function() use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->withdrawals();
    });
    
    $router->get('/admin/withdrawals/{id}', function($id) use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->withdrawalDetail($id);
    });
    
    $router->post('/admin/withdrawals/{id}/approve', function($id) use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->approveWithdrawal($id);
    });
    
    $router->post('/admin/withdrawals/{id}/reject', function($id) use ($api, $checkAdmin) {
        $checkAdmin();
        $controller = new AdminController($api);
        return $controller->rejectWithdrawal($id);
    });
    
    // Dispatch request
    $method = $_SERVER['REQUEST_METHOD'];
    $path = $_GET['path'] ?? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    
    // Strip subfolder prefix
    $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    if ($scriptDir !== '' && strpos($path, $scriptDir) === 0) {
        $path = substr($path, strlen($scriptDir));
    }
    
    if (empty($path)) {
        $path = '/';
    }
    
    echo $router->dispatch($method, $path);
    
} catch (Exception $e) {
    http_response_code(500);
    echo "<h1>Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    
    if (getenv('APP_DEBUG')) {
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    }
    
    error_log("ApexTrade Error: " . $e->getMessage());
    error_log($e->getTraceAsString());
}
?>
