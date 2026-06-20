# Bugfix Technical Design

## Overview
Fix the login "Not Found" error where Apache returns its default 404 page instead of routing requests through the application's `index.php` entry point. This occurs when Apache's mod_rewrite module is not properly configured to process `.htaccess` rewrite rules.

## Bug Details

### Current Defect
When users attempt to access `/login` (or other application routes), Apache returns its default 404 error page with signature "Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12" instead of routing the request through `index.php` where it would be processed by the application Router.

### Root Cause Analysis
1. **Primary Cause**: Apache mod_rewrite not enabled or not processing `.htaccess` rules correctly
2. **Secondary Cause**: Competing implementations - standalone `login.php` file exists alongside router-based `/login` route in `index.php`
3. **Impact**: Users cannot log in, application appears broken, security headers not applied

## Expected Behavior
All application requests (GET, POST, PUT, DELETE) to `/login`, `/register`, `/dashboard`, `/traders`, `/portfolio`, `/markets` and other defined routes should route through `index.php` and be processed by the Router, regardless of Apache mod_rewrite configuration.

## Hypothesized Root Cause
The application relies entirely on Apache's `.htaccess` rewrite rules for routing. When mod_rewrite is disabled or misconfigured:
1. Requests to `/login` cannot find a physical file `login.php` (or the file exists but is in wrong location)
2. Apache returns its default 404 page instead of invoking `index.php`
3. The application's custom 404 handler (`View::render('errors/404')`) is never reached

## Correctness Properties

### Property 1: Routing Consistency
For any HTTP request to application endpoints (`/login`, `/register`, `/dashboard`, etc.):
- MUST route through `index.php`
- MUST be processed by Router::dispatch()
- MUST NOT return Apache default 404 page

### Property 2: Static File Preservation
For any request to static files (CSS, JS, images, fonts):
- MUST be served directly by Apache
- MUST NOT route through `index.php`
- MUST maintain correct Content-Type headers

### Property 3: Error Handling Consistency
When a route is not found:
- MUST return application's custom 404 page (`View::render('errors/404')`)
- MUST NOT include Apache server signature
- HTTP status code MUST be 404

## Fix Implementation

### Approach: Dual-Layer Routing System
Implement a PHP-based routing fallback that works independently of Apache configuration while preserving existing `.htaccess` behavior for environments with mod_rewrite enabled.

#### Step 1: Modify index.php for Request Detection
```php
// At the beginning of index.php, before session start:
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

// Normalize request path (strip subfolder prefix if present)
if ($scriptDir !== '' && strpos($requestPath, $scriptDir) === 0) {
    $requestPath = substr($requestPath, strlen($scriptDir));
}

// Static file extensions to serve directly
$staticExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'ico', 'svg', 'woff', 'woff2', 'ttf', 'eot'];

// Check if request is for static file
$pathInfo = pathinfo($requestPath);
if (isset($pathInfo['extension']) && in_array(strtolower($pathInfo['extension']), $staticExtensions)) {
    $staticFilePath = __DIR__ . $requestPath;
    if (file_exists($staticFilePath) && is_file($staticFilePath)) {
        serveStaticFile($staticFilePath);
        exit;
    }
}

// Otherwise, continue with normal application routing
```

#### Step 2: Add Static File Serving Helper
```php
function serveStaticFile($filePath) {
    $extensionMap = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
        'svg' => 'image/svg+xml',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject'
    ];
    
    $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $contentType = $extensionMap[$extension] ?? 'application/octet-stream';
    
    header("Content-Type: $contentType");
    header("Content-Length: " . filesize($filePath));
    readfile($filePath);
}
```

#### Step 3: Handle Direct PHP File Access
For `login.php` and `register.php` files that currently exist:
1. **Option A**: Remove the files and rely entirely on routing through `index.php`
2. **Option B**: Modify files to redirect to routed equivalent
```php
// In login.php and register.php (if kept):
require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

// Load environment, start session, etc.

// Redirect to routed version
$redirectPath = '/login'; // or '/register'
header("Location: $redirectPath");
exit;
```

#### Step 4: Update Router Error Handling
Ensure Router::dispatch() properly handles all not-found cases and returns the application's 404 page.

## Testing Strategy

### Property-Based Test 1: Routing Through Index.php
```php
// Test that all application endpoints route through index.php
// regardless of Apache configuration
```

### Property-Based Test 2: Static File Serving
```php
// Test that static files are served directly with correct headers
// and don't route through index.php
```

### Property-Based Test 3: Custom 404 Handling
```php
// Test that 404 responses come from application, not Apache
// and don't contain Apache server signature
```

### Integration Tests
1. Test with Apache mod_rewrite enabled (should work as before)
2. Test with Apache mod_rewrite disabled (should work with PHP fallback)
3. Test mixed scenarios (some static files, some application routes)

## Risk Mitigation

### High Risk: Static File Serving Performance
- PHP-based file serving is slower than Apache
- **Mitigation**: Only use PHP fallback when Apache routing fails
- **Mitigation**: Add caching headers to reduce repeated file reads

### Medium Risk: Routing Conflicts
- PHP routing might conflict with Apache routing
- **Mitigation**: Clear separation - PHP only handles when Apache fails
- **Mitigation**: Add configuration flag to disable PHP fallback

### Low Risk: Backward Compatibility
- Existing `.htaccess` configuration remains primary
- PHP fallback only activates when Apache routing fails
- No changes to application logic

## Implementation Priority
1. **P0**: Fix login POST requests failing with Apache 404
2. **P1**: Ensure all application routes work without mod_rewrite
3. **P2**: Maintain static file serving performance
4. **P3**: Clean up duplicate PHP files (login.php, register.php)