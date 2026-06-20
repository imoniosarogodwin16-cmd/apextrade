<?php
/**
 * ApexTrade PHP Frontend - Main Application Entry Point
 * 
 * This file serves as the router and entry point for all requests.
 * It loads configuration, initializes the application, and dispatches requests.
 */

// Error reporting configuration
error_reporting(E_ALL);
ini_set('display_errors', 1); // Show errors for debugging
ini_set('log_errors', 1);

// Define app constants
define('APP_ROOT', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);

// Load .env file manually
function loadEnv($path) {
    if (!file_exists($path)) {
        return;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            
            // Remove quotes
            if (preg_match('/^"(.*)"$/', $value, $matches)) {
                $value = $matches[1];
            } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
                $value = $matches[1];
            }
            
            $_ENV[$name] = $value;
            putenv("$name=$value");
        }
    }
}

// Load .env
loadEnv(__DIR__ . '/../.env');

// Try to load config
try {
    require_once __DIR__ . '/../config/config.php';
} catch (Exception $e) {
    error_log("Config load error: " . $e->getMessage());
}

// Try to load autoloader
try {
    require_once __DIR__ . '/../src/autoload.php';
} catch (Exception $e) {
    error_log("Autoloader error: " . $e->getMessage());
    die("<h1>500 Error</h1><p>Autoloader failed: " . htmlspecialchars($e->getMessage()) . "</p>");
}

// Use statements - must be at top level, not inside try-catch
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

// Make core classes globally accessible (views need this)
class_alias('App\Core\Csrf', 'Csrf');
class_alias('App\Core\View', 'View');
class_alias('App\Core\Session', 'Session');
class_alias('App\Core\Router', 'Router');
class_alias('App\Core\ApiClient', 'ApiClient');

try {
    
    // Start session
    Session::start();
    
    // Apply security headers middleware
    SecurityHeadersMiddleware::handle();
    
    // Apply CSRF middleware for POST requests
    CsrfMiddleware::handle();
    
    // Initialize API client
    $apiBaseUrl = getenv('API_BASE_URL') ?: 'http://localhost:8081';
    
    $api = new ApiClient($apiBaseUrl);
    
    // Initialize router
    $router = new Router();
    
    // Guest routes
    $router->get('/', function() use ($api) {
        if (Session::isAuthenticated()) {
            header('Location: /dashboard');
            exit;
        }
        
        header('Content-Type: text/html');
        readfile(__DIR__ . '/index.html');
    });
    
    // API Routes (JSON responses)
    $router->get('/api/v1/traders', function() {
        $controller = new TradersApiController();
        return $controller->index();
    });
    
    $router->get('/api/v1/traders/{id}', function($id) {
        $controller = new TradersApiController();
        return $controller->show($id);
    });
    
    // Static HTML landing pages
    $router->get('/index.html', function() {
        header('Content-Type: text/html');
        readfile(__DIR__ . '/index.html');
    });
    $router->get('/features.html', function() {
        header('Content-Type: text/html');
        readfile(__DIR__ . '/features.html');
    });
    $router->get('/platform.html', function() {
        header('Content-Type: text/html');
        readfile(__DIR__ . '/platform.html');
    });
    $router->get('/pricing.html', function() {
        header('Content-Type: text/html');
        readfile(__DIR__ . '/pricing.html');
    });
    $router->get('/security.html', function() {
        header('Content-Type: text/html');
        readfile(__DIR__ . '/security.html');
    });
    $router->get('/contact.html', function() {
        header('Content-Type: text/html');
        readfile(__DIR__ . '/contact.html');
    });
    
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
    
    // Authenticated routes
    $router->get('/dashboard', function() use ($api) {
        $controller = new DashboardController($api);
        return $controller->index();
    });
    
    $router->get('/traders', function() use ($api) {
        $controller = new TradersController($api);
        return $controller->index();
    });
    
    $router->get('/traders/{id}', function($id) use ($api) {
        $controller = new TradersController($api);
        return $controller->show($id);
    });
    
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
    
    $router->post('/portfolio/adjust/{copyId}', function($copyId) use ($api) {
        $controller = new PortfolioController($api);
        return $controller->adjustAllocation($copyId);
    });
    
    $router->get('/markets', function() use ($api) {
        $controller = new MarketsController($api);
        return $controller->index();
    });
    
    $router->get('/wallet', function() use ($api) {
        $controller = new WalletController($api);
        return $controller->index();
    });
    
    $router->get('/wallet/deposit', function() use ($api) {
        $controller = new WalletController($api);
        return $controller->deposit();
    });
    
    $router->post('/wallet/deposit', function() use ($api) {
        $controller = new WalletController($api);
        return $controller->deposit();
    });
    
    $router->get('/investment', function() use ($api) {
        $controller = new InvestmentController($api);
        return $controller->index();
    });
    
    $router->get('/investment/staking', function() use ($api) {
        $controller = new InvestmentController($api);
        return $controller->staking();
    });
    
    $router->post('/investment/staking', function() use ($api) {
        $controller = new InvestmentController($api);
        return $controller->staking();
    });
    
    $router->get('/investment/dca', function() use ($api) {
        $controller = new InvestmentController($api);
        return $controller->dca();
    });
    
    $router->get('/investment/baskets', function() use ($api) {
        $controller = new InvestmentController($api);
        return $controller->baskets();
    });
    
    $router->get('/kyc', function() use ($api) {
        $controller = new KycController($api);
        return $controller->index();
    });
    
    $router->get('/kyc/submit', function() use ($api) {
        $controller = new KycController($api);
        return $controller->submit();
    });
    
    $router->post('/kyc/submit', function() use ($api) {
        $controller = new KycController($api);
        return $controller->submit();
    });
    
    $router->get('/security', function() use ($api) {
        $controller = new SecurityController($api);
        return $controller->index();
    });
    
    $router->post('/security/anti-phishing', function() use ($api) {
        $controller = new SecurityController($api);
        return $controller->updateAntiPhishing();
    });
    
    $router->get('/profile', function() use ($api) {
        AuthMiddleware::handle();
        $user = Session::get('user');
        return View::render('profile', ['user' => $user], 'app');
    });
    
    $router->get('/support', function() use ($api) {
        AuthMiddleware::handle();
        $user = Session::get('user');
        return View::render('support', ['user' => $user, 'title' => 'Support - ApexTrade'], 'app');
    });
    
    // Admin Check Helper
    $checkAdmin = function() {
        AuthMiddleware::handle();
        if (!(Session::get('user')['is_admin'] ?? false)) {
            Session::flash('error', 'You do not have permission to access this area');
            header('Location: /dashboard');
            exit;
        }
    };
    
    // Admin Routes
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
    
    $router->post('/logout', function() use ($api) {
        $controller = new AuthController($api);
        return $controller->logout();
    });
    
    // Legal Pages
    $router->get('/terms', function() {
        return View::render('terms', ['title' => 'Terms of Service - ApexTrade'], Session::isAuthenticated() ? 'app' : 'guest');
    });
    $router->get('/privacy', function() {
        return View::render('privacy', ['title' => 'Privacy Policy - ApexTrade'], Session::isAuthenticated() ? 'app' : 'guest');
    });
    $router->get('/disclaimer', function() {
        return View::render('disclaimer', ['title' => 'Risk Disclaimer - ApexTrade'], Session::isAuthenticated() ? 'app' : 'guest');
    });
    
    // Dispatch request
    $method = $_SERVER['REQUEST_METHOD'];
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    
    // Strip subfolder prefix
    $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    if ($scriptDir !== '' && strpos($uri, $scriptDir) === 0) {
        $uri = substr($uri, strlen($scriptDir));
    }
    if (empty($uri)) {
        $uri = '/';
    }
    
    // Log request
    error_log("=== REQUEST: $method $uri ===");
    
    // Dispatch
    echo $router->dispatch($method, $uri);
    
} catch (Exception $e) {
    // Show error
    http_response_code(500);
    echo "<h1>Application Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    
    if (getenv('APP_DEBUG')) {
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    }
    
    error_log("ERROR: " . $e->getMessage());
    error_log($e->getTraceAsString());
}
?>
