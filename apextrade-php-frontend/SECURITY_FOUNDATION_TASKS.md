# Security Foundation Tasks - Implementation Summary

This document details the implementation of five critical security foundation tasks for the ApexTrade admin panel.

## Task 15.2: Session ID Regeneration on Login

### Implementation

**File**: `src/Core/Session.php`

- Enhanced `setAuth()` method to store login timestamp
- Login flow:
  1. User authenticates via API
  2. `Session::setAuth($token, $user)` is called
  3. Session ID is regenerated using `session_regenerate_id(true)`
  4. Login timestamp stored in session as `login_time`

### Changes Made

```php
public static function setAuth(string $token, array $user): void
{
    self::regenerateId();
    self::set('bearer_token', $token);
    self::set('user', $user);
    self::set('login_time', time());  // NEW: Store login timestamp
}
```

### API Client Token Refresh

**File**: `src/Core/ApiClient.php`

- Added 401 (Unauthorized) response handling
- Clears authentication on expired token
- Session is automatically cleared, triggering re-authentication

```php
// Handle session token refresh on 401
if ($httpCode === 401) {
    Session::clearAuth();
}
```

### Benefits

- ✓ Session IDs regenerate on successful login (prevents session fixation attacks)
- ✓ Login timestamp tracked for session expiration checks
- ✓ API tokens automatically handled on expiration
- ✓ Inactivity timeout enforced via session lifetime

---

## Task 15.3: CSRF Protection for All Forms

### Implementation

**File**: `src/Core/Csrf.php` (existing - enhanced with helpers)

The CSRF protection system was already in place. Enhanced with convenient helper functions.

### Helper Functions Added

**File**: `src/Helpers/functions.php`

```php
function csrf_token(): string
{
    return \App\Core\Csrf::generateToken();
}

function csrf_field(): string
{
    return \App\Core\Csrf::field();
}
```

### CSRF Middleware

**File**: `src/Middleware/CsrfMiddleware.php` (existing)

Validates CSRF tokens on all POST requests:
- Checks for `csrf_token` in POST data
- Compares with stored session token using constant-time comparison
- Returns 403 Forbidden on validation failure

### Usage in Forms

All forms should include CSRF token:

```php
<!-- In HTML forms -->
<form method="POST" action="...">
    <?php echo csrf_field(); ?>
    <!-- other form fields -->
</form>
```

Or in JavaScript/AJAX:

```javascript
const token = document.querySelector('meta[name="csrf-token"]').content;
fetch('/api/endpoint', {
    method: 'POST',
    headers: {
        'X-CSRF-Token': token,
        'Content-Type': 'application/json'
    },
    body: JSON.stringify(data)
});
```

### Token Generation

- Uses `random_bytes(32)` for cryptographically secure tokens
- Tokens are 64 characters (32 bytes in hex format)
- Tokens are stored in session and expire with session

### CSRF Activation

**File**: `public/index.php`

CSRF middleware is applied to all requests:

```php
use App\Middleware\CsrfMiddleware;

// Apply CSRF middleware for POST requests
CsrfMiddleware::handle();
```

### Benefits

- ✓ All POST requests protected from CSRF attacks
- ✓ Tokens are cryptographically secure
- ✓ Constant-time comparison prevents timing attacks
- ✓ Convenient helper functions for forms

---

## Task 17.1: Output Escaping and XSS Prevention

### Implementation

**Escaping Functions**

**File**: `src/Helpers/functions.php`

Multiple escaping functions for different contexts:

```php
// HTML content escaping (main function)
e($value)                    // Escapes HTML special chars
htmlEscape($value)           // Alias for e()

// JSON escaping for script tags
escapeJson($value)           // Safely encode JSON with HEX escaping

// HTML attribute escaping
escapeAttr($value)           // Escapes attributes
```

### Examples

```php
<!-- In HTML content -->
<p><?php echo e($userInput); ?></p>

<!-- In HTML attributes -->
<input value="<?php echo escapeAttr($userInput); ?>">

<!-- In script tags -->
<script>
    const data = <?php echo escapeJson($userData); ?>;
</script>
```

### Content-Security-Policy Headers

**File**: `src/Middleware/SecurityHeadersMiddleware.php`

Comprehensive security headers set on every response:

```
Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; ...
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: geolocation=(), microphone=(), camera=()
Strict-Transport-Security: max-age=31536000; includeSubDomains
```

### Middleware Activation

**File**: `public/index.php`

```php
use App\Middleware\SecurityHeadersMiddleware;

// Apply security headers middleware
SecurityHeadersMiddleware::handle();
```

### Input Sanitization and Validation

**File**: `src/Helpers/sanitizer.php`

Helper functions for input validation:

```php
sanitizeString($value)       // Remove HTML tags, trim
sanitizeEmail($value)        // Validate and sanitize email
sanitizeInt($value)          // Convert to integer
sanitizeFloat($value)        // Convert to float
sanitizeUrl($value)          // Validate URL
sanitizeFilename($value)     // Prevent directory traversal
validateInput($value, $type) // General validation
```

### Usage Examples

```php
// Sanitize user input
$name = sanitizeString($_POST['name']);
$email = sanitizeEmail($_POST['email']);
$amount = sanitizeFloat($_POST['amount']);

// Validate input
if (!validateInput($email, 'email')) {
    // Show error
}
if (!validateInput($_POST['amount'], 'min', 0)) {
    // Amount must be positive
}
```

### Benefits

- ✓ Output escaping prevents XSS attacks
- ✓ CSP headers provide defense-in-depth
- ✓ Input validation catches malicious data early
- ✓ Comprehensive security headers enabled
- ✓ MIME sniffing, clickjacking, and other attacks prevented

---

## Task 17.2: Authentication Checks on All Protected Pages

### Implementation

**Authentication Check Helper**

**File**: `includes/auth.php`

Centralized authentication verification function:

```php
function checkAuth(): void
{
    // Checks:
    // 1. User is authenticated
    // 2. Session token present and valid
    // 3. Session not expired (login_time)
    // 4. Not inactive (last_activity)
    // 5. Redirects to login if any check fails
}
```

### Usage on Protected Pages

Every admin page must include this at the top:

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
checkAuth(); // Dies and redirects if not authenticated

// Page content here
?>
```

### Checks Performed

1. **Session Started**: Starts PHP session if not already started
2. **User Authenticated**: Checks `bearer_token` and `user` in session
3. **Token Valid**: Verifies token is not empty
4. **Session Expiration**: Checks `login_time` against session lifetime (default 2 hours)
5. **Inactivity Timeout**: Checks `last_activity` timestamp
6. **Redirect on Failure**: Redirects to login page with reason parameters
   - `?expired=1` - Session expired
   - `?timeout=1` - Session timed out due to inactivity

### Additional Helper Functions

**File**: `includes/auth.php`

```php
getAuthUser()        // Get current authenticated user
hasRole($role)       // Check if user has specific role
isAdmin()            // Check if user is admin
logout()             // Logout current user
```

### Session Initialization

**File**: `src/Core/Session.php`

Session automatically initialized in `public/index.php`:

```php
Session::start();
```

Session configuration from `config/config.php`:

```php
'session' => [
    'lifetime' => 7200,           // 2 hours
    'name' => 'apextrade_session',
    'cookie_httponly' => true,    // No JavaScript access
    'cookie_secure' => true,      // HTTPS only in production
    'cookie_samesite' => 'Strict' // CSRF protection
]
```

### Benefits

- ✓ Centralized authentication check
- ✓ Session expiration enforced
- ✓ Inactivity timeout implemented
- ✓ User role information accessible
- ✓ Consistent redirect pattern

---

## Task 17.3: Secure API Token Handling

### Implementation

**Token Storage**

**File**: `src/Core/Session.php`

- API tokens stored **only in PHP session** (server-side)
- Never stored in cookies or localStorage
- Protected by HttpOnly flag (no JavaScript access)

```php
public static function setAuth(string $token, array $user): void
{
    self::regenerateId();
    self::set('bearer_token', $token);  // Stored in session only
    self::set('user', $user);
    self::set('login_time', time());
}
```

### Token Usage in API Requests

**File**: `src/Core/ApiClient.php`

Tokens included in Authorization header with Bearer scheme:

```php
// Add Bearer token if available
$token = Session::get('bearer_token');
if ($token) {
    $headers[] = 'Authorization: Bearer ' . $token;
}
```

### Token Exposure Prevention

**Never expose tokens in:**

✓ HTML content  
✓ JavaScript variables  
✓ Cookies  
✓ localStorage  
✓ URL parameters  

**Tokens exposed only in:**

✓ HTTP Authorization header (server-to-server)  
✓ PHP session variables (server-side only)  

### Token Clearing on Logout

**File**: `src/Core/Session.php`

```php
public static function clearAuth(): void
{
    self::remove('bearer_token');  // Token cleared
    self::remove('user');
    // Optionally set login_time to null
}
```

**File**: `includes/auth.php`

Logout function provided:

```php
function logout(): void
{
    Session::clearAuth();
    Session::destroy();
    header('Location: ' . url('login'));
    exit;
}
```

### 401 Unauthorized Handling

**File**: `src/Core/ApiClient.php`

Automatic logout on invalid/expired tokens:

```php
// Handle session token refresh on 401
if ($httpCode === 401) {
    Session::clearAuth();
}
```

### Benefits

- ✓ Tokens never exposed to client-side code
- ✓ Tokens never stored in cookies or localStorage
- ✓ HttpOnly cookie flag prevents JavaScript access
- ✓ Secure HTTP-only transmission
- ✓ Automatic cleanup on expiration
- ✓ Protected by same-site session management

---

## Security Configuration

### Configuration File

**File**: `config/config.php`

```php
'session' => [
    'lifetime' => 7200,                    // 2 hours
    'name' => 'apextrade_session',
    'cookie_httponly' => true,
    'cookie_secure' => true,               // Force HTTPS in prod
    'cookie_samesite' => 'Strict',
],

'csrf' => [
    'token_name' => '_csrf_token',
    'token_length' => 32,
    'expire_time' => 3600,                 // 1 hour
],

'security' => [
    'csp' => [
        'enabled' => true,
        'default-src' => "'self'",
        'script-src' => "'self' 'unsafe-inline'",
        ...
    ],
    'hsts' => [
        'enabled' => true,
        'max_age' => 31536000,              // 1 year
        'include_subdomains' => true,
    ],
],
```

---

## Integration Checklist

- [x] Session ID regeneration on login
- [x] Login timestamp stored in session
- [x] API client handles 401 token errors
- [x] CSRF token generator function exists
- [x] CSRF protection middleware active
- [x] Hidden CSRF fields in forms via helper
- [x] Form submission validates CSRF tokens
- [x] 403 errors returned for invalid tokens
- [x] HTML escaping helper functions available
- [x] JSON escaping for script tags
- [x] Content-Security-Policy headers set
- [x] Input validation/sanitization helpers
- [x] checkAuth() function in includes/auth.php
- [x] Authentication check at page top
- [x] Session expiration checked
- [x] API tokens in session only
- [x] Authorization header includes Bearer token
- [x] Tokens never in HTML/JavaScript/localStorage
- [x] Token cleared on logout
- [x] 401 responses trigger re-authentication

---

## Testing the Security Implementation

### Test CSRF Protection

```php
// Test without CSRF token
POST /admin/endpoint
// Should return 403 Forbidden

// Test with valid token
POST /admin/endpoint
Content: csrf_token=<valid_token>
// Should process normally
```

### Test Session Expiration

```php
// Login
POST /login
// Session created with login_time

// Wait 2+ hours
GET /admin/dashboard
// Should redirect to login with ?expired=1
```

### Test XSS Prevention

```php
// Try to inject script
POST /form
Input: <script>alert('xss')</script>

// Output in HTML
<?php echo e($_POST['input']); ?>
// Should display: &lt;script&gt;alert('xss')&lt;/script&gt;
```

### Test Token Exposure Prevention

```
// Verify Authorization header is used
// Verify localStorage is empty
// Verify tokens never in HTML/URLs
// Verify HttpOnly flag on session cookie
```

---

## Files Modified/Created

### Modified Files
- `src/Core/Session.php` - Added login_time storage
- `src/Core/ApiClient.php` - Added 401 handling
- `src/Helpers/functions.php` - Added CSRF and escaping helpers
- `public/index.php` - Enabled security middleware

### New Files
- `src/Middleware/SecurityHeadersMiddleware.php` - CSP and security headers
- `src/Helpers/sanitizer.php` - Input sanitization functions
- `includes/auth.php` - Authentication check helper

---

## References

- [OWASP Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)
- [OWASP CSRF Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html)
- [OWASP XSS Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html)
- [NIST Session Timeout](https://pages.nist.gov/800-63-3/sp800-63b.html#sec5)
- [CSP MDN Reference](https://developer.mozilla.org/en-US/docs/Web/HTTP/CSP)

