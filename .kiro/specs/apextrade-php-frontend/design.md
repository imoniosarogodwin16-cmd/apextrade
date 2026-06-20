# Design Document: ApexTrade PHP Frontend

## Introduction

This document outlines the architectural design for the ApexTrade PHP Frontend, a server-side rendered web application that provides a complete user interface for cryptocurrency copy trading. The frontend integrates with the existing Laravel backend API using PHP, HTML5, CSS3, and vanilla JavaScript. The design emphasizes security (CSRF protection, XSS prevention), performance (caching, minimal JavaScript), and responsive design for desktop, tablet, and mobile devices.

## Overview

The ApexTrade PHP Frontend follows a traditional MVC-inspired architecture with server-side rendering:

- **Controllers**: Handle HTTP requests, coordinate API calls, and render views
- **API Client**: cURL-based HTTP client for Laravel backend communication
- **Session Manager**: Secure PHP session handling with authentication state
- **View Templates**: PHP templates with HTML/CSS and vanilla JavaScript enhancements
- **CSRF Protection**: Token-based protection for all state-changing operations
- **XSS Prevention**: Output escaping and Content Security Policy headers

## Technology Stack

- **Server**: PHP 8.1+ with built-in server or Apache/Nginx
- **API Communication**: cURL for HTTP requests to Laravel backend
- **Session Storage**: PHP native sessions with file or Redis backend
- **Templating**: Pure PHP templates (no framework)
- **Frontend**: HTML5, CSS3 (with Flexbox/Grid), Vanilla JavaScript (ES6)
- **Security**: CSRF tokens, HttpOnly/Secure cookies, XSS output escaping
- **Charts**: Chart.js for trader performance visualization

## Directory Structure

```
apextrade-php-frontend/
├── config/
│   └── config.php              # Application configuration
├── public/
│   ├── index.php               # Entry point
│   ├── assets/
│   │   ├── css/
│   │   │   ├── main.css        # Main stylesheet
│   │   │   ├── responsive.css  # Responsive design
│   │   │   └── components.css  # Component styles
│   │   └── js/
│   │       ├── app.js          # Main JavaScript
│   │       ├── api.js          # API client utilities
│   │       ├── chart.js        # Chart.js library
│   │       └── components/
│   │           ├── modal.js
│   │           ├── toast.js
│   │           └── table.js
├── src/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── TradersController.php
│   │   ├── PortfolioController.php
│   │   └── MarketsController.php
│   ├── Core/
│   │   ├── ApiClient.php
│   │   ├── Router.php
│   │   ├── Session.php
│   │   ├── Csrf.php
│   │   ├── View.php
│   │   └── Request.php
│   ├── Middleware/
│   │   ├── AuthMiddleware.php
│   │   ├── CsrfMiddleware.php
│   │   └── GuestMiddleware.php
│   └── Helpers/
│       ├── functions.php       # Global helper functions
│       └── validators.php      # Input validation
├── views/
│   ├── layouts/
│   │   ├── app.php             # Main layout with nav/header
│   │   └── guest.php           # Layout for login/register
│   ├── pages/
│   │   ├── login.php
│   │   ├── register.php
│   │   ├── dashboard.php
│   │   ├── traders.php
│   │   ├── trader-profile.php
│   │   ├── portfolio.php
│   │   └── markets.php
│   ├── components/
│   │   ├── nav.php
│   │   ├── header.php
│   │   ├── footer.php
│   │   ├── trader-card.php
│   │   ├── market-row.php
│   │   └── copy-modal.php
│   └── partials/
│       ├── errors.php
│       └── toast.php
└── logs/
    └── app.log
```


## Core Components

### 1. Router

The Router component handles URL routing and dispatches requests to controllers.

```php
// src/Core/Router.php
class Router
{
    private array $routes = [];
    
    public function get(string $path, callable $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }
    
    public function post(string $path, callable $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }
    
    private function addRoute(string $method, string $path, callable $handler): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
        ];
    }
    
    public function dispatch(string $method, string $uri): mixed
    {
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && $this->matchPath($route['path'], $uri, $params)) {
                return call_user_func_array($route['handler'], $params);
            }
        }
        
        http_response_code(404);
        return View::render('errors/404');
    }
    
    private function matchPath(string $pattern, string $uri, &$params = []): bool
    {
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $pattern);
        $pattern = '#^' . $pattern . '$#';
        
        if (preg_match($pattern, $uri, $matches)) {
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            return true;
        }
        
        return false;
    }
}
```


### 2. API Client

The API Client handles all communication with the Laravel backend API.

```php
// src/Core/ApiClient.php
class ApiClient
{
    private string $baseUrl;
    private int $timeout = 30;
    
    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }
    
    public function get(string $endpoint, array $params = []): array
    {
        $url = $this->baseUrl . $endpoint;
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        return $this->request('GET', $url);
    }
    
    public function post(string $endpoint, array $data = []): array
    {
        $url = $this->baseUrl . $endpoint;
        return $this->request('POST', $url, $data);
    }
    
    public function put(string $endpoint, array $data = []): array
    {
        $url = $this->baseUrl . $endpoint;
        return $this->request('PUT', $url, $data);
    }
    
    public function delete(string $endpoint): array
    {
        $url = $this->baseUrl . $endpoint;
        return $this->request('DELETE', $url);
    }
    
    private function request(string $method, string $url, array $data = []): array
    {
        $ch = curl_init();
        
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        
        // Add Bearer token if available
        $token = Session::get('bearer_token');
        if ($token) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => config('ssl_verify', true),
        ]);
        
        if (in_array($method, ['POST', 'PUT', 'DELETE'])) {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if (!empty($data)) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return [
                'success' => false,
                'error' => $error,
                'status' => 0,
                'data' => null,
            ];
        }
        
        $decoded = json_decode($response, true);
        
        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'status' => $httpCode,
            'data' => $decoded['data'] ?? null,
            'error' => $decoded['error'] ?? null,
        ];
    }
}
```


### 3. Session Manager

The Session Manager provides secure session handling with authentication state.

```php
// src/Core/Session.php
class Session
{
    private static bool $started = false;
    
    public static function start(): void
    {
        if (self::$started) {
            return;
        }
        
        // Security settings
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', config('session_secure', '1'));
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.gc_maxlifetime', config('session_lifetime', '7200'));
        
        session_start();
        self::$started = true;
        
        // Regenerate session ID for new sessions
        if (!self::has('_token')) {
            session_regenerate_id(true);
        }
        
        // Check session timeout
        if (self::has('last_activity')) {
            $inactive = time() - self::get('last_activity');
            if ($inactive > config('session_lifetime', 7200)) {
                self::destroy();
                return;
            }
        }
        
        self::set('last_activity', time());
    }
    
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }
    
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }
    
    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }
    
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }
    
    public static function destroy(): void
    {
        if (self::$started) {
            session_unset();
            session_destroy();
            self::$started = false;
        }
    }
    
    public static function regenerateId(): void
    {
        session_regenerate_id(true);
    }
    
    public static function isAuthenticated(): bool
    {
        return self::has('bearer_token') && self::has('user');
    }
    
    public static function setAuth(string $token, array $user): void
    {
        self::regenerateId();
        self::set('bearer_token', $token);
        self::set('user', $user);
    }
    
    public static function clearAuth(): void
    {
        self::remove('bearer_token');
        self::remove('user');
    }
}
```


### 4. CSRF Protection

The CSRF component generates and validates tokens for form submissions.

```php
// src/Core/Csrf.php
class Csrf
{
    public static function generateToken(): string
    {
        if (!Session::has('csrf_token')) {
            $token = bin2hex(random_bytes(32));
            Session::set('csrf_token', $token);
        }
        
        return Session::get('csrf_token');
    }
    
    public static function validateToken(string $token): bool
    {
        $sessionToken = Session::get('csrf_token');
        
        if (!$sessionToken || !$token) {
            return false;
        }
        
        // Constant-time comparison to prevent timing attacks
        return hash_equals($sessionToken, $token);
    }
    
    public static function field(): string
    {
        $token = self::generateToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
    
    public static function metaTag(): string
    {
        $token = self::generateToken();
        return '<meta name="csrf-token" content="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
}
```


### 5. View Renderer

The View component renders PHP templates with automatic XSS protection.

```php
// src/Core/View.php
class View
{
    private static string $viewsPath = __DIR__ . '/../../views';
    
    public static function render(string $view, array $data = [], string $layout = 'app'): string
    {
        ob_start();
        
        extract($data);
        
        $viewFile = self::$viewsPath . '/pages/' . $view . '.php';
        
        if (!file_exists($viewFile)) {
            throw new Exception("View not found: {$view}");
        }
        
        include $viewFile;
        
        $content = ob_get_clean();
        
        if ($layout) {
            $layoutFile = self::$viewsPath . '/layouts/' . $layout . '.php';
            
            if (file_exists($layoutFile)) {
                ob_start();
                include $layoutFile;
                $content = ob_get_clean();
            }
        }
        
        return $content;
    }
    
    public static function component(string $component, array $data = []): void
    {
        extract($data);
        
        $componentFile = self::$viewsPath . '/components/' . $component . '.php';
        
        if (file_exists($componentFile)) {
            include $componentFile;
        }
    }
}


// Helper function for escaping output
function e(mixed $value): string
{
    if (is_null($value)) {
        return '';
    }
    
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Helper function for JSON encoding in JavaScript contexts
function json_escape(mixed $value): string
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
```

### 6. Middleware

Middleware handles request preprocessing like authentication and CSRF validation.

```php
// src/Middleware/AuthMiddleware.php
class AuthMiddleware
{
    public static function handle(): void
    {
        if (!Session::isAuthenticated()) {
            header('Location: /login');
            exit;
        }
    }
}

// src/Middleware/GuestMiddleware.php
class GuestMiddleware
{
    public static function handle(): void
    {
        if (Session::isAuthenticated()) {
            header('Location: /dashboard');
            exit;
        }
    }
}

// src/Middleware/CsrfMiddleware.php
class CsrfMiddleware
{
    public static function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            
            if (!Csrf::validateToken($token)) {
                http_response_code(403);
                die('CSRF token validation failed');
            }
        }
    }
}
```


## Controllers

### 1. AuthController

Handles user authentication: login, register, and logout.

```php
// src/Controllers/AuthController.php
class AuthController
{
    private ApiClient $api;
    
    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }
    
    public function showLogin(): string
    {
        GuestMiddleware::handle();
        return View::render('login', [], 'guest');
    }
    
    public function showRegister(): string
    {
        GuestMiddleware::handle();
        return View::render('register', [], 'guest');
    }
    
    public function login(): void
    {
        CsrfMiddleware::handle();
        
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        // Validate input
        $errors = [];
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Valid email is required';
        }
        if (empty($password)) {
            $errors['password'] = 'Password is required';
        }
        
        if (!empty($errors)) {
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            header('Location: /login');
            exit;
        }
        
        // Call API
        $response = $this->api->post('/v1/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);
        
        if ($response['success']) {
            $token = $response['data']['token'];
            $user = $response['data']['user'];
            
            Session::setAuth($token, $user);
            Session::set('success', 'Login successful');
            
            header('Location: /dashboard');
            exit;
        } else {
            Session::set('errors', ['general' => $response['error']['message'] ?? 'Login failed']);
            Session::set('old', $_POST);
            header('Location: /login');
            exit;
        }
    }
    
    public function register(): void
    {
        CsrfMiddleware::handle();
        
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        // Validate input
        $errors = [];
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Valid email is required';
        }
        if (empty($password)) {
            $errors['password'] = 'Password is required';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters';
        }
        
        if (!empty($errors)) {
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            header('Location: /register');
            exit;
        }
        
        // Call API
        $response = $this->api->post('/v1/auth/register', [
            'email' => $email,
            'password' => $password,
        ]);
        
        if ($response['success']) {
            $token = $response['data']['token'];
            $user = $response['data']['user'];
            
            Session::setAuth($token, $user);
            Session::set('success', 'Registration successful');
            
            header('Location: /dashboard');
            exit;
        } else {
            $errorMessage = $response['error']['message'] ?? 'Registration failed';
            $errors = $response['error']['errors'] ?? ['general' => $errorMessage];
            
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            header('Location: /register');
            exit;
        }
    }
    
    public function logout(): void
    {
        CsrfMiddleware::handle();
        AuthMiddleware::handle();
        
        // Call API logout endpoint
        $this->api->post('/v1/auth/logout');
        
        // Clear session
        Session::clearAuth();
        Session::set('success', 'Logged out successfully');
        
        header('Location: /login');
        exit;
    }
}
```


### 2. DashboardController

Displays the main dashboard with portfolio summary, top traders, and market overview.

```php
// src/Controllers/DashboardController.php
class DashboardController
{
    private ApiClient $api;
    
    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }
    
    public function index(): string
    {
        AuthMiddleware::handle();
        
        $user = Session::get('user');
        $userId = $user['id'];
        
        // Fetch dashboard data in parallel
        $portfolio = $this->api->get("/v1/portfolios/{$userId}");
        $topTraders = $this->api->get('/v1/traders', ['sort' => 'roi_30d', 'per_page' => 5]);
        $markets = $this->api->get('/v1/markets', ['limit' => 5]);
        
        return View::render('dashboard', [
            'portfolio' => $portfolio['data'] ?? null,
            'topTraders' => $topTraders['data'] ?? [],
            'markets' => $markets['data'] ?? [],
        ]);
    }
}
```


### 3. TradersController

Handles trader discovery, search, and profile display.

```php
// src/Controllers/TradersController.php
class TradersController
{
    private ApiClient $api;
    
    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }
    
    public function index(): string
    {
        AuthMiddleware::handle();
        
        $params = [
            'search' => $_GET['search'] ?? '',
            'sort' => $_GET['sort'] ?? 'roi_30d',
            'direction' => $_GET['direction'] ?? 'desc',
            'page' => $_GET['page'] ?? 1,
            'per_page' => 20,
        ];
        
        $response = $this->api->get('/v1/traders', $params);
        
        return View::render('traders', [
            'traders' => $response['data'] ?? [],
            'pagination' => $response['meta']['pagination'] ?? null,
            'params' => $params,
        ]);
    }
    
    public function show(string $id): string
    {
        AuthMiddleware::handle();
        
        // Fetch trader details
        $trader = $this->api->get("/v1/traders/{$id}");
        $performance = $this->api->get("/v1/traders/{$id}/performance", ['timeframe' => '30d']);
        $positions = $this->api->get("/v1/traders/{$id}/positions");
        $history = $this->api->get("/v1/traders/{$id}/history");
        
        if (!$trader['success']) {
            http_response_code(404);
            return View::render('errors/404');
        }
        
        return View::render('trader-profile', [
            'trader' => $trader['data'],
            'performance' => $performance['data'] ?? [],
            'positions' => $positions['data'] ?? [],
            'history' => $history['data'] ?? [],
        ]);
    }
}
```


### 4. PortfolioController

Handles portfolio display and copy trading operations.

```php
// src/Controllers/PortfolioController.php
class PortfolioController
{
    private ApiClient $api;
    
    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }
    
    public function index(): string
    {
        AuthMiddleware::handle();
        
        $user = Session::get('user');
        $userId = $user['id'];
        
        $response = $this->api->get("/v1/portfolios/{$userId}");
        
        return View::render('portfolio', [
            'portfolio' => $response['data'] ?? null,
        ]);
    }
    
    public function copyTrader(): void
    {
        CsrfMiddleware::handle();
        AuthMiddleware::handle();
        
        $user = Session::get('user');
        $traderId = $_POST['trader_id'] ?? '';
        $allocation = $_POST['allocation'] ?? '';
        $stopLoss = $_POST['stop_loss_percent'] ?? '';
        
        // Validate input
        $errors = [];
        if (empty($traderId) || !is_numeric($traderId)) {
            $errors['trader_id'] = 'Valid trader ID is required';
        }
        if (empty($allocation) || !is_numeric($allocation) || $allocation < 10) {
            $errors['allocation'] = 'Allocation must be at least $10';
        }
        if (empty($stopLoss) || !is_numeric($stopLoss) || $stopLoss < 1 || $stopLoss > 50) {
            $errors['stop_loss_percent'] = 'Stop loss must be between 1% and 50%';
        }
        
        if (!empty($errors)) {
            echo json_encode(['success' => false, 'errors' => $errors]);
            exit;
        }
        
        // Call API
        $response = $this->api->post('/v1/copies', [
            'user_id' => $user['id'],
            'trader_id' => $traderId,
            'allocation' => floatval($allocation),
            'stop_loss_percent' => floatval($stopLoss),
        ]);
        
        if ($response['success']) {
            echo json_encode(['success' => true, 'data' => $response['data']]);
        } else {
            echo json_encode(['success' => false, 'error' => $response['error']]);
        }
        exit;
    }
    
    public function stopCopying(string $copyId): void
    {
        CsrfMiddleware::handle();
        AuthMiddleware::handle();
        
        $response = $this->api->delete("/v1/copies/{$copyId}");
        
        if ($response['success']) {
            Session::set('success', 'Stopped copying trader');
        } else {
            Session::set('errors', ['general' => 'Failed to stop copying']);
        }
        
        header('Location: /portfolio');
        exit;
    }
    
    public function adjustAllocation(string $copyId): void
    {
        CsrfMiddleware::handle();
        AuthMiddleware::handle();
        
        $newAllocation = $_POST['allocation'] ?? '';
        
        if (empty($newAllocation) || !is_numeric($newAllocation) || $newAllocation < 10) {
            Session::set('errors', ['allocation' => 'Allocation must be at least $10']);
            header('Location: /portfolio');
            exit;
        }
        
        $response = $this->api->put("/v1/copies/{$copyId}", [
            'allocation' => floatval($newAllocation),
        ]);
        
        if ($response['success']) {
            Session::set('success', 'Allocation adjusted successfully');
        } else {
            Session::set('errors', ['general' => 'Failed to adjust allocation']);
        }
        
        header('Location: /portfolio');
        exit;
    }
}
```


### 5. MarketsController

Handles market data display and filtering.

```php
// src/Controllers/MarketsController.php
class MarketsController
{
    private ApiClient $api;
    
    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }
    
    public function index(): string
    {
        AuthMiddleware::handle();
        
        $params = [
            'filter' => $_GET['filter'] ?? '',
            'search' => $_GET['search'] ?? '',
            'sort' => $_GET['sort'] ?? 'symbol',
            'direction' => $_GET['direction'] ?? 'asc',
            'page' => $_GET['page'] ?? 1,
            'per_page' => 50,
        ];
        
        $response = $this->api->get('/v1/markets', $params);
        
        return View::render('markets', [
            'markets' => $response['data'] ?? [],
            'pagination' => $response['meta']['pagination'] ?? null,
            'params' => $params,
        ]);
    }
}
```


## Frontend JavaScript Architecture

The frontend uses vanilla JavaScript with a component-based structure for interactivity.

### 1. API Client (JavaScript)

```javascript
// public/assets/js/api.js
class Api {
    constructor(baseUrl) {
        this.baseUrl = baseUrl;
        this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    }
    
    async request(method, endpoint, data = null) {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
        };
        
        if (data && method !== 'GET') {
            options.body = JSON.stringify({ ...data, csrf_token: this.csrfToken });
        }
        
        try {
            const response = await fetch(this.baseUrl + endpoint, options);
            const json = await response.json();
            
            return {
                success: response.ok,
                status: response.status,
                data: json,
            };
        } catch (error) {
            return {
                success: false,
                error: error.message,
            };
        }
    }
    
    get(endpoint) {
        return this.request('GET', endpoint);
    }
    
    post(endpoint, data) {
        return this.request('POST', endpoint, data);
    }
    
    put(endpoint, data) {
        return this.request('PUT', endpoint, data);
    }
    
    delete(endpoint) {
        return this.request('DELETE', endpoint);
    }
}
```


### 2. Toast Notifications

```javascript
// public/assets/js/components/toast.js
class Toast {
    static show(message, type = 'info', duration = 3000) {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        
        const container = document.getElementById('toast-container') || this.createContainer();
        container.appendChild(toast);
        
        setTimeout(() => toast.classList.add('show'), 10);
        
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }
    
    static createContainer() {
        const container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
        return container;
    }
    
    static success(message) {
        this.show(message, 'success');
    }
    
    static error(message) {
        this.show(message, 'error');
    }
}
```

### 3. Modal Component

```javascript
// public/assets/js/components/modal.js
class Modal {
    constructor(modalId) {
        this.modal = document.getElementById(modalId);
        this.overlay = this.modal?.querySelector('.modal-overlay');
        this.closeBtn = this.modal?.querySelector('.modal-close');
        
        this.bindEvents();
    }
    
    bindEvents() {
        if (!this.modal) return;
        
        this.closeBtn?.addEventListener('click', () => this.close());
        this.overlay?.addEventListener('click', () => this.close());
        
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen()) {
                this.close();
            }
        });
    }
    
    open() {
        this.modal?.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    close() {
        this.modal?.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    isOpen() {
        return this.modal?.classList.contains('active');
    }
}
```


### 4. Copy Trader Form Handler

```javascript
// public/assets/js/app.js
document.addEventListener('DOMContentLoaded', () => {
    // Copy trader form
    const copyForm = document.getElementById('copy-trader-form');
    if (copyForm) {
        copyForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(copyForm);
            const data = {
                trader_id: formData.get('trader_id'),
                allocation: formData.get('allocation'),
                stop_loss_percent: formData.get('stop_loss_percent'),
            };
            
            const api = new Api('');
            const response = await api.post('/portfolio/copy', data);
            
            if (response.success) {
                Toast.success('Trader copied successfully');
                const modal = new Modal('copy-trader-modal');
                modal.close();
                
                // Reload page to show updated portfolio
                setTimeout(() => location.reload(), 1000);
            } else {
                const errors = response.data?.errors || {};
                displayFormErrors(errors);
                Toast.error('Failed to copy trader');
            }
        });
    }
    
    // Table sorting
    const sortableHeaders = document.querySelectorAll('[data-sortable]');
    sortableHeaders.forEach(header => {
        header.addEventListener('click', () => {
            const column = header.dataset.sortable;
            const currentDirection = header.dataset.direction || 'asc';
            const newDirection = currentDirection === 'asc' ? 'desc' : 'asc';
            
            const url = new URL(window.location);
            url.searchParams.set('sort', column);
            url.searchParams.set('direction', newDirection);
            
            window.location = url.toString();
        });
    });
});

function displayFormErrors(errors) {
    // Clear existing errors
    document.querySelectorAll('.error-message').forEach(el => el.remove());
    
    // Display new errors
    for (const [field, message] of Object.entries(errors)) {
        const input = document.querySelector(`[name="${field}"]`);
        if (input) {
            const error = document.createElement('div');
            error.className = 'error-message';
            error.textContent = message;
            input.parentElement.appendChild(error);
        }
    }
}
```


## Security Implementation

### 1. XSS Prevention

All user-generated content and API responses are escaped before rendering:

```php
// In all view files
<h1><?= e($trader['username']) ?></h1>
<p><?= e($trader['bio']) ?></p>

// For JSON in JavaScript contexts
<script>
const traderData = <?= json_escape($trader) ?>;
</script>
```

### 2. CSRF Protection

All forms include CSRF tokens:

```php
// In form views
<form method="POST" action="/login">
    <?= Csrf::field() ?>
    <!-- form fields -->
</form>

// In layout head
<?= Csrf::metaTag() ?>
```

### 3. Session Security

Session configuration in `config/config.php`:

```php
return [
    'session_lifetime' => 7200,  // 2 hours
    'session_secure' => true,    // HTTPS only
    'session_httponly' => true,  // No JS access
    'session_samesite' => 'Strict',
    'api_base_url' => getenv('API_BASE_URL') ?: 'http://localhost:8000/api',
    'ssl_verify' => getenv('SSL_VERIFY') !== 'false',
    'debug' => getenv('APP_DEBUG') === 'true',
];
```

### 4. Content Security Policy

Headers set in entry point:

```php
// public/index.php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
```


## Responsive Design

CSS breakpoints follow mobile-first approach:

```css
/* Mobile-first base styles */
.container {
    padding: 1rem;
}

/* Tablet: 769px and up */
@media (min-width: 769px) {
    .container {
        padding: 2rem;
        max-width: 960px;
        margin: 0 auto;
    }
    
    .nav-menu {
        display: flex;
    }
    
    .hamburger-icon {
        display: none;
    }
}

/* Desktop: 1025px and up */
@media (min-width: 1025px) {
    .container {
        max-width: 1200px;
    }
    
    .trader-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

/* Mobile: 768px and below */
@media (max-width: 768px) {
    .nav-menu {
        display: none;
        flex-direction: column;
    }
    
    .nav-menu.active {
        display: flex;
    }
    
    .hamburger-icon {
        display: block;
    }
    
    table {
        display: block;
        overflow-x: auto;
    }
    
    .trader-grid {
        grid-template-columns: 1fr;
    }
    
    input, button {
        min-height: 44px; /* Touch-friendly */
    }
}
```


## Error Handling

### 1. API Error Handling

```php
// Helper function
function handleApiError(array $response, string $defaultMessage = 'An error occurred'): void
{
    if (!$response['success']) {
        $errorMessage = $response['error']['message'] ?? $defaultMessage;
        
        if ($response['status'] === 401) {
            Session::clearAuth();
            header('Location: /login');
            exit;
        }
        
        if ($response['status'] === 500) {
            $errorMessage = 'Server error. Please try again later.';
        }
        
        Session::set('errors', ['general' => $errorMessage]);
        
        // Log error
        logError('API Error', [
            'endpoint' => $response['endpoint'] ?? 'unknown',
            'status' => $response['status'],
            'error' => $errorMessage,
        ]);
    }
}
```

### 2. Logging

```php
// src/Helpers/functions.php
function logError(string $message, array $context = []): void
{
    $logFile = __DIR__ . '/../../logs/app.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextJson = json_encode($context);
    
    $logMessage = "[{$timestamp}] ERROR: {$message} | Context: {$contextJson}\n";
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

function logInfo(string $message, array $context = []): void
{
    if (!config('debug', false)) {
        return;
    }
    
    $logFile = __DIR__ . '/../../logs/app.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextJson = json_encode($context);
    
    $logMessage = "[{$timestamp}] INFO: {$message} | Context: {$contextJson}\n";
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}
```


## Data Flow Examples

### 1. Login Flow

```
User submits login form
    ↓
AuthController::login()
    ↓
Validate CSRF token (CsrfMiddleware)
    ↓
Validate input (email format, password present)
    ↓
ApiClient::post('/v1/auth/login', credentials)
    ↓
Laravel API authenticates user
    ↓
API returns {success: true, data: {token, user}}
    ↓
Session::setAuth(token, user)
    ↓
Session::regenerateId()
    ↓
Redirect to /dashboard
```

### 2. Copy Trader Flow

```
User fills copy trader form in modal
    ↓
JavaScript handles form submit
    ↓
Validate client-side (allocation ≥ 10, stop loss 1-50%)
    ↓
POST to /portfolio/copy with CSRF token
    ↓
PortfolioController::copyTrader()
    ↓
Validate CSRF token
    ↓
Validate server-side
    ↓
ApiClient::post('/v1/copies', data)
    ↓
Laravel API validates business rules (sufficient funds, not already copying)
    ↓
API creates copy relationship
    ↓
Return success JSON
    ↓
JavaScript shows success toast
    ↓
Reload page to show updated portfolio
```

### 3. Market Data Display Flow

```
User navigates to /markets
    ↓
MarketsController::index()
    ↓
Check authentication (AuthMiddleware)
    ↓
Get query parameters (filter, search, sort)
    ↓
ApiClient::get('/v1/markets', params)
    ↓
Laravel API queries database with filters
    ↓
API returns paginated market pairs
    ↓
View::render('markets', data)
    ↓
Template loops through markets
    ↓
Each market row uses e() to escape values
    ↓
Apply color coding based on 24h change
    ↓
Render pagination controls
```


## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system—essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property Reflection

After analyzing all acceptance criteria, I identified the following areas of potential redundancy:

1. **Authentication flow properties**: Properties about token storage, session management, and redirects are related but test distinct behaviors (storage vs. redirect vs. session ID regeneration)
2. **CSRF token properties**: Token generation, inclusion, and validation are sequential steps that should be tested separately
3. **Form validation properties**: Client-side and server-side validation test different layers
4. **API communication properties**: Header setting, timeout, and response parsing are distinct behaviors
5. **XSS prevention**: All output escaping can be consolidated into a single comprehensive property

**Consolidations made:**
- Combined all XSS escaping requirements into Property 15 (comprehensive output escaping)
- Combined CSRF token inclusion in forms and meta tags into Property 3
- Combined API header requirements into Property 6

### Property 1: Login API Request Format

*For any* valid email and password combination, when submitting the login form, the API client SHALL send a POST request to the Laravel API /auth/login endpoint with Content-Type application/json.

**Validates: Requirements 1.1, 4.1**

### Property 2: Bearer Token Storage on Authentication

*For any* successful authentication response from the Laravel API containing a bearer token, the Session Manager SHALL store the token in the session.

**Validates: Requirements 1.2, 2.4**


### Property 3: Session ID Regeneration on Authentication

*For any* successful authentication response, the Session Manager SHALL regenerate the session ID, ensuring the session ID after authentication differs from the session ID before authentication.

**Validates: Requirements 1.3**

### Property 4: Session Cookie Security Flags

*For any* created user session, the session cookie SHALL have HttpOnly flag enabled, Secure flag enabled, and SameSite attribute set to Strict.

**Validates: Requirements 1.4, 1.5, 1.6**

### Property 5: Authentication Check for Protected Pages

*For any* request to an authenticated page without a valid bearer token in the session, the application SHALL redirect to the login page.

**Validates: Requirements 1.7, 1.8**

### Property 6: Logout Session Cleanup

*For any* authenticated user who initiates logout, the Session Manager SHALL destroy the session, remove the bearer token, and the application SHALL send a POST request to the Laravel API /auth/logout endpoint.

**Validates: Requirements 1.10, 1.11**

### Property 7: Email Format Validation

*For any* string submitted in an email field, the application SHALL reject the input if it does not match a valid email format.

**Validates: Requirements 2.1, 16.2**

### Property 8: CSRF Token Generation Length

*For any* generated CSRF token, the token SHALL have a minimum length of 32 characters.

**Validates: Requirements 3.4**


### Property 9: CSRF Token Inclusion in Forms

*For any* rendered form that performs a POST request, the application SHALL include the CSRF token as both a hidden input field in the form and in a meta tag in the page head.

**Validates: Requirements 3.2, 3.3**

### Property 10: CSRF Token Validation

*For any* POST request, if the submitted CSRF token does not match the session-stored token or is missing, the application SHALL return an HTTP 403 response.

**Validates: Requirements 3.5, 3.7, 3.8**

### Property 11: API Request Headers

*For any* API request made by the API client, the request SHALL include Content-Type header set to application/json, Accept header set to application/json, and if a bearer token is available, an Authorization header with the bearer token.

**Validates: Requirements 4.1, 4.2, 4.3**

### Property 12: API Response Parsing

*For any* HTTP response from the Laravel API, the API client SHALL parse the JSON response body and return a response object containing success (boolean), data, error, and status fields.

**Validates: Requirements 4.6, 4.9**

### Property 13: API Success Status Determination

*For any* HTTP response from the Laravel API with status code between 200 and 299 inclusive, the API client SHALL set the success flag to true; for any status code outside this range, the success flag SHALL be false.

**Validates: Requirements 4.7, 4.8**


### Property 14: Trader Display Completeness

*For any* trader returned from the Laravel API, when displaying the trader in the UI, the application SHALL show the trader's username, ROI, AUM, win rate, and risk level.

**Validates: Requirements 5.2**

### Property 15: XSS Prevention Through Output Escaping

*For any* user-generated content or API response data rendered in HTML, the View Renderer SHALL escape all HTML special characters using UTF-8 encoding, including quotes, and when rendering data in HTML attributes, SHALL use htmlspecialchars function, and when rendering JSON data for JavaScript, SHALL use json_encode with flags that prevent XSS.

**Validates: Requirements 11.1, 11.2, 11.3, 11.4, 11.5, 11.6**

### Property 16: Copy Trading Allocation Validation

*For any* copy trading allocation input, if the allocation amount is less than 10, the application SHALL display a validation error and prevent form submission.

**Validates: Requirements 7.2**

### Property 17: Stop Loss Percentage Validation

*For any* stop loss percentage input, if the value is less than 1 or greater than 50, the application SHALL display a validation error and prevent form submission.

**Validates: Requirements 7.3, 7.4**

### Property 18: Market Pair Color Coding

*For any* market pair with a positive 24-hour change percentage, the application SHALL display the change in green color; for any market pair with a negative 24-hour change percentage, the application SHALL display the change in red color.

**Validates: Requirements 9.3, 9.4**


### Property 19: Portfolio Data Display

*For any* portfolio returned from the Laravel API, when displaying the portfolio page, the application SHALL show total portfolio value, daily PnL, unrealized PnL, total profit, and total fees paid.

**Validates: Requirements 8.2**

### Property 20: Dashboard Data Aggregation

*For any* authenticated user accessing the dashboard, the application SHALL request and display portfolio data from /portfolios/{userId}, top traders data from /traders with sort=roi_30d, and market data from /markets with limit=5.

**Validates: Requirements 10.1, 10.2, 10.3**

### Property 21: Form Validation Error Display

*For any* form submission with validation errors returned by the Laravel API, the application SHALL display field-specific error messages next to the relevant form inputs.

**Validates: Requirements 2.6, 13.2, 16.7**

### Property 22: Required Field Validation

*For any* form with required fields, when submitted with empty required fields, the application SHALL display an error message indicating which fields are required and prevent submission.

**Validates: Requirements 16.1**

### Property 23: Password Length Validation

*For any* registration form password input with length less than 8 characters, the application SHALL display a password length validation error.

**Validates: Requirements 16.3**


### Property 24: Validation Error Removal

*For any* form input with a displayed validation error, when the user corrects the input value, the application SHALL remove the error message immediately.

**Validates: Requirements 16.5**

### Property 25: Numeric Field Validation

*For any* numeric field input, when a non-numeric value is entered, the application SHALL display a numeric validation error.

**Validates: Requirements 16.4**

### Property 26: Navigation Menu Authentication State

*For any* authenticated user viewing any page, the application SHALL highlight the corresponding navigation menu item for the current page.

**Validates: Requirements 14.3**

### Property 27: Unauthenticated Access Redirect

*For any* non-authenticated user attempting to access an authenticated page, the application SHALL redirect to the login page.

**Validates: Requirements 14.4**

### Property 28: Authenticated User Login Page Redirect

*For any* authenticated user attempting to access the login or register page, the application SHALL redirect to the dashboard page.

**Validates: Requirements 14.5**

### Property 29: Configuration Reading

*For any* configuration value (API base URL, session lifetime, debug mode, SSL verification), the application SHALL read the value from an environment variable or configuration file, and if not set, SHALL use secure default values.

**Validates: Requirements 19.1, 19.2, 19.3, 19.4, 19.7**


### Property 30: Error Logging

*For any* API request failure or PHP error that occurs, the application SHALL log the error details including timestamp, endpoint (if applicable), status code, error message, file, line number, and context to the log file.

**Validates: Requirements 20.1, 20.2, 20.6**

### Property 31: Debug Mode Error Display

*For any* error that occurs, if debug mode is enabled, the application SHALL display detailed error information; if debug mode is disabled, the application SHALL display generic error messages without exposing sensitive information.

**Validates: Requirements 19.5, 19.6, 20.3, 20.4**

### Property 32: Trader Profile Data Completeness

*For any* trader profile page, the application SHALL display the trader's total ROI, max drawdown, Sharpe ratio, win rate, average trade duration, total trades, performance history chart, open positions table, and trade history table.

**Validates: Requirements 6.2, 6.4, 6.6, 6.8**

### Property 33: Success Notification Display

*For any* successful form submission or state-changing operation, the application SHALL display a success toast notification.

**Validates: Requirements 13.3**

### Property 34: API Error Notification

*For any* API request that fails due to a network error, the application SHALL display a toast notification with an error message.

**Validates: Requirements 13.1**


### Property 35: Unauthorized Response Redirect

*For any* API response with status code 401 Unauthorized, the application SHALL redirect the user to the login page.

**Validates: Requirements 13.4**

### Property 36: Table Sorting

*For any* table with sortable column headers, when a user clicks a column header, the application SHALL sort the table by that column; when clicking the same header again, SHALL reverse the sort direction.

**Validates: Requirements 5.5, 5.6**

### Property 37: Modal Escape Key Closure

*For any* open modal dialog, when the user presses the Escape key or clicks outside the modal, the application SHALL close the modal.

**Validates: Requirements 7.10**

### Property 38: Pagination Control Navigation

*For any* paginated list with pagination controls, when a user clicks a pagination control (next, previous, or page number), the application SHALL request the corresponding page from the Laravel API.

**Validates: Requirements 5.8, 5.9**

## Testing Strategy

### Unit Testing

Unit tests will verify specific behaviors and business logic:

- **CSRF Token Generation**: Test token length, uniqueness, and storage
- **Email Validation**: Test valid and invalid email formats
- **Session Management**: Test session creation, timeout, and destruction
- **Form Validation**: Test allocation amounts, stop loss percentages, required fields
- **Output Escaping**: Test XSS prevention with malicious input strings
- **API Client**: Test request header construction and response parsing


### Property-Based Testing

Property tests will validate universal properties across randomized inputs (minimum 100 iterations per test):

Each property test must reference its design document property using the tag format:
**Feature: apextrade-php-frontend, Property {number}: {property_text}**

Examples:
- **Feature: apextrade-php-frontend, Property 8: CSRF Token Generation Length** - Generate 100+ random CSRF tokens and verify all meet minimum 32-character length
- **Feature: apextrade-php-frontend, Property 7: Email Format Validation** - Generate random valid and invalid email strings, verify validation correctly accepts/rejects
- **Feature: apextrade-php-frontend, Property 15: XSS Prevention Through Output Escaping** - Generate strings with HTML/JavaScript injection attempts, verify all are properly escaped
- **Feature: apextrade-php-frontend, Property 16: Copy Trading Allocation Validation** - Generate random allocation values (including < 10, = 10, > 10), verify validation behavior
- **Feature: apextrade-php-frontend, Property 18: Market Pair Color Coding** - Generate random market pairs with positive/negative/zero changes, verify correct color coding

### Integration Testing

Integration tests will verify end-to-end flows with the Laravel API:

- **Authentication Flow**: Full login/logout cycle with real API
- **Copy Trading**: Create copy relationship and verify portfolio update
- **Market Data Display**: Fetch and render market data with filters
- **Trader Discovery**: Search, sort, and paginate traders
- **Session Security**: Verify cookie attributes in HTTP responses
- **SSL Verification**: Test HTTPS communication when enabled
- **Responsive Design**: Test layout behavior at breakpoints (768px, 1024px)

### Accessibility Testing

Automated tools and manual verification:

- **Keyboard Navigation**: Tab through interactive elements
- **Screen Reader Compatibility**: ARIA labels and semantic HTML
- **Color Contrast**: WCAG AA compliance (4.5:1 ratio)
- **Focus Indicators**: Visible focus states
- **Alt Text**: All informational images


## Performance Considerations

### 1. Caching Strategy

```php
// Simple in-memory cache for page request
class Cache
{
    private static array $store = [];
    private static int $defaultTtl = 60;
    
    public static function remember(string $key, int $ttl, callable $callback): mixed
    {
        if (self::has($key)) {
            return self::get($key);
        }
        
        $value = $callback();
        self::set($key, $value, $ttl);
        
        return $value;
    }
    
    public static function set(string $key, mixed $value, int $ttl = null): void
    {
        $ttl = $ttl ?? self::$defaultTtl;
        
        self::$store[$key] = [
            'value' => $value,
            'expires' => time() + $ttl,
        ];
    }
    
    public static function get(string $key, mixed $default = null): mixed
    {
        if (!self::has($key)) {
            return $default;
        }
        
        return self::$store[$key]['value'];
    }
    
    public static function has(string $key): bool
    {
        if (!isset(self::$store[$key])) {
            return false;
        }
        
        if (self::$store[$key]['expires'] < time()) {
            unset(self::$store[$key]);
            return false;
        }
        
        return true;
    }
}
```

### 2. Asset Optimization

```html
<!-- In layout head -->
<link rel="stylesheet" href="/assets/css/main.min.css">
<link rel="stylesheet" href="/assets/css/responsive.min.css">

<!-- Before closing body tag -->
<script src="/assets/js/app.min.js" defer></script>
```

### 3. Image Optimization

```html
<!-- Specify dimensions to prevent layout shift -->
<img src="/assets/images/logo.png" alt="ApexTrade Logo" width="200" height="50">
```


## Deployment Configuration

### Environment Variables (.env)

```env
APP_DEBUG=false
API_BASE_URL=https://api.apextrade.com/v1
SESSION_LIFETIME=7200
SESSION_SECURE=true
SSL_VERIFY=true
LOG_LEVEL=error
```

### Web Server Configuration

#### Apache (.htaccess)

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /
    
    # Redirect to HTTPS
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
    
    # Route all requests to index.php
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ index.php [QSA,L]
</IfModule>

# Security headers
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "DENY"
    Header set X-XSS-Protection "1; mode=block"
    Header set Referrer-Policy "strict-origin-when-cross-origin"
</IfModule>
```

#### Nginx

```nginx
server {
    listen 80;
    server_name apextrade.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name apextrade.com;
    root /var/www/apextrade-php-frontend/public;
    index index.php;
    
    ssl_certificate /path/to/cert.pem;
    ssl_certificate_key /path/to/key.pem;
    
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "DENY" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\. {
        deny all;
    }
}
```


## Route Definitions

The application routes are defined in `public/index.php`:

```php
// public/index.php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

// Start session
Session::start();

// Set security headers
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");

// Initialize API client
$api = new ApiClient(config('api_base_url'));

// Initialize router
$router = new Router();

// Guest routes
$router->get('/', function() use ($api) {
    if (Session::isAuthenticated()) {
        header('Location: /dashboard');
        exit;
    }
    header('Location: /login');
    exit;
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

$router->post('/logout', function() use ($api) {
    $controller = new AuthController($api);
    return $controller->logout();
});

// Dispatch request
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

echo $router->dispatch($method, $uri);
```


## View Templates

### Main Layout (views/layouts/app.php)

```php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'ApexTrade - Copy Trading Platform') ?></title>
    <?= Csrf::metaTag() ?>
    <link rel="stylesheet" href="/assets/css/main.css">
    <link rel="stylesheet" href="/assets/css/responsive.css">
</head>
<body>
    <?php View::component('nav'); ?>
    
    <main class="container">
        <?php if (Session::has('success')): ?>
            <div class="alert alert-success">
                <?= e(Session::get('success')) ?>
                <?php Session::remove('success'); ?>
            </div>
        <?php endif; ?>
        
        <?php if (Session::has('errors')): ?>
            <?php $errors = Session::get('errors'); ?>
            <?php if (isset($errors['general'])): ?>
                <div class="alert alert-error">
                    <?= e($errors['general']) ?>
                </div>
            <?php endif; ?>
            <?php Session::remove('errors'); ?>
        <?php endif; ?>
        
        <?= $content ?? '' ?>
    </main>
    
    <?php View::component('footer'); ?>
    
    <div id="toast-container"></div>
    
    <script src="/assets/js/api.js"></script>
    <script src="/assets/js/components/toast.js"></script>
    <script src="/assets/js/components/modal.js"></script>
    <script src="/assets/js/app.js"></script>
</body>
</html>
```


### Navigation Component (views/components/nav.php)

```php
<nav class="navbar">
    <div class="nav-container">
        <a href="/dashboard" class="nav-logo">
            <img src="/assets/images/logo.png" alt="ApexTrade Logo" width="150" height="40">
        </a>
        
        <button class="hamburger-icon" aria-label="Toggle menu">
            <span></span>
            <span></span>
            <span></span>
        </button>
        
        <ul class="nav-menu">
            <li><a href="/dashboard" class="<?= $_SERVER['REQUEST_URI'] === '/dashboard' ? 'active' : '' ?>">Dashboard</a></li>
            <li><a href="/traders" class="<?= strpos($_SERVER['REQUEST_URI'], '/traders') === 0 ? 'active' : '' ?>">Traders</a></li>
            <li><a href="/portfolio" class="<?= $_SERVER['REQUEST_URI'] === '/portfolio' ? 'active' : '' ?>">Portfolio</a></li>
            <li><a href="/markets" class="<?= $_SERVER['REQUEST_URI'] === '/markets' ? 'active' : '' ?>">Markets</a></li>
            <li>
                <form method="POST" action="/logout" style="display: inline;">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn-link">Logout</button>
                </form>
            </li>
        </ul>
    </div>
</nav>

<script>
document.querySelector('.hamburger-icon')?.addEventListener('click', function() {
    document.querySelector('.nav-menu')?.classList.toggle('active');
});
</script>
```


### Login Page (views/pages/login.php)

```php
<div class="auth-container">
    <div class="auth-card">
        <h1>Login to ApexTrade</h1>
        
        <form method="POST" action="/login">
            <?= Csrf::field() ?>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    value="<?= e(Session::get('old')['email'] ?? '') ?>"
                    required 
                    aria-describedby="email-error"
                >
                <?php if (isset($errors['email'])): ?>
                    <div class="error-message" id="email-error"><?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    required
                    aria-describedby="password-error"
                >
                <?php if (isset($errors['password'])): ?>
                    <div class="error-message" id="password-error"><?= e($errors['password']) ?></div>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="btn btn-primary">Login</button>
        </form>
        
        <p class="auth-footer">
            Don't have an account? <a href="/register">Register here</a>
        </p>
    </div>
</div>

<?php Session::remove('old'); ?>
```


### Trader Card Component (views/components/trader-card.php)

```php
<?php
// Usage: View::component('trader-card', ['trader' => $traderData]);
?>

<div class="trader-card">
    <div class="trader-header">
        <?php if (!empty($trader['avatar'])): ?>
            <img src="<?= e($trader['avatar']) ?>" alt="<?= e($trader['username']) ?>" class="trader-avatar">
        <?php else: ?>
            <div class="trader-avatar-placeholder"><?= strtoupper(substr(e($trader['username']), 0, 2)) ?></div>
        <?php endif; ?>
        <div class="trader-info">
            <h3><?= e($trader['username']) ?></h3>
            <span class="risk-badge risk-<?= strtolower(e($trader['risk_level'])) ?>">
                <?= e($trader['risk_level']) ?> Risk
            </span>
        </div>
    </div>
    
    <div class="trader-stats">
        <div class="stat">
            <span class="stat-label">ROI (30d)</span>
            <span class="stat-value <?= $trader['roi_30d'] >= 0 ? 'positive' : 'negative' ?>">
                <?= $trader['roi_30d'] >= 0 ? '+' : '' ?><?= number_format($trader['roi_30d'], 2) ?>%
            </span>
        </div>
        <div class="stat">
            <span class="stat-label">AUM</span>
            <span class="stat-value">$<?= number_format($trader['aum'], 0) ?></span>
        </div>
        <div class="stat">
            <span class="stat-label">Win Rate</span>
            <span class="stat-value"><?= number_format($trader['win_rate'], 1) ?>%</span>
        </div>
        <div class="stat">
            <span class="stat-label">Copiers</span>
            <span class="stat-value"><?= number_format($trader['copiers_count'], 0) ?></span>
        </div>
    </div>
    
    <div class="trader-actions">
        <a href="/traders/<?= e($trader['id']) ?>" class="btn btn-secondary">View Profile</a>
    </div>
</div>
```


## Summary

The ApexTrade PHP Frontend design provides:

1. **Secure Architecture**: CSRF protection, XSS prevention, secure session management with HttpOnly/Secure/SameSite cookies
2. **Clean Separation**: Router, Controllers, API Client, Session Manager, View Renderer as distinct components
3. **API Integration**: Robust cURL-based client with timeout handling, header management, and error parsing
4. **Responsive Design**: Mobile-first CSS with breakpoints at 768px and 1024px
5. **User Experience**: Toast notifications, modal dialogs, loading indicators, form validation feedback
6. **Performance**: Request caching, asset minification, image optimization
7. **Accessibility**: Semantic HTML, ARIA labels, keyboard navigation, color contrast compliance
8. **Testability**: 38 correctness properties with clear validation criteria for property-based testing
9. **Error Handling**: Comprehensive logging, graceful degradation, user-friendly error messages
10. **Deployment Ready**: Environment-based configuration, web server configurations, security headers

The design follows PHP best practices with minimal dependencies, making it maintainable and deployable on standard LAMP/LEMP stacks. All user-facing content is escaped for XSS prevention, all state-changing operations are CSRF-protected, and all authenticated routes require valid bearer tokens from the Laravel API.

