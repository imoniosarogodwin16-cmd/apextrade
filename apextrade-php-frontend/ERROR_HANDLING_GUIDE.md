# ApexTrade Admin Panel - Error Handling Guide

## Overview

The ApexTrade Admin Panel implements comprehensive error handling across all frontend and backend components to provide users with clear, actionable error messages while maintaining detailed logs for debugging.

## Error Handling Components

### 1. Client-Side Error Handling (JavaScript)

#### ErrorAlert Component

The `ErrorAlert` component provides a centralized way to display error messages to users.

**Features:**
- Displays errors in fixed position (top-right corner)
- Multiple error types: error, warning, info
- Auto-dismiss or manual dismissal
- Responsive design for mobile/tablet
- Escaped HTML to prevent XSS attacks

**Usage:**

```javascript
// Show a generic error
ErrorAlert.show('Error Title', 'Error description here', 'error', 0);

// Show validation errors
ErrorAlert.showValidationError(['Field 1 is required', 'Field 2 must be a number']);

// Show API error
ErrorAlert.showApiError({
    status: 404,
    error: 'User not found'
});
```

#### API Request Handler

The `apiRequest()` function provides comprehensive error handling for all API calls:

```javascript
async function apiRequest(url, method = 'GET', data = null) {
    // Shows loading indicator
    LoadingIndicator.show();
    
    try {
        // Makes request with 30-second timeout
        // Handles various error scenarios:
        // - 401: Unauthorized (redirects to login)
        // - 403: Forbidden (permission denied)
        // - 404: Not Found
        // - 500: Server Error
        // - Network timeouts
        // - Invalid JSON responses
        
        const response = await apiRequest('/admin/users');
        
        if (!response) {
            // Error was already displayed to user
            return;
        }
        
        // Process successful response
    } finally {
        LoadingIndicator.hide();
    }
}
```

#### Global Error Handlers

```javascript
// Catches uncaught JavaScript errors
window.addEventListener('error', (event) => {
    console.error('[Uncaught Error]', event.error);
    ErrorAlert.show('Unexpected Error', 'An unexpected error occurred...', 'error', 8000);
});

// Catches unhandled promise rejections
window.addEventListener('unhandledrejection', (event) => {
    console.error('[Unhandled Promise Rejection]', event.reason);
    ErrorAlert.show('Request Failed', 'An error occurred while processing...', 'error', 8000);
});
```

### 2. Backend Error Handling (PHP)

#### AdminApiClient Error Handling

The `AdminApiClient` class handles all API communication with comprehensive error handling:

**HTTP Status Code Handling:**

| Status Code | Meaning | Action |
|------------|---------|--------|
| 400 | Bad Request | Display validation errors |
| 401 | Unauthorized | Auto-logout and redirect to login |
| 403 | Forbidden | Display permission denied message |
| 404 | Not Found | Display not found message |
| 409 | Conflict | Display conflict message |
| 422 | Validation Error | Display validation errors |
| 429 | Too Many Requests | Display rate limit message |
| 500 | Server Error | Display generic error message |
| 503 | Service Unavailable | Display service unavailable message |

**Usage:**

```php
$api = new AdminApiClient();

// Make API call
$users = $api->getUsers(['page' => 1]);

// Check for errors
if ($api->hasError()) {
    $error = $api->getLastError();
    // Handle error...
}

// Clear error for next request
$api->clearError();
```

**Error Logging:**

All API errors are logged to PHP error log with detailed information:
```
[API Error] HTTP 404 on /admin/users/999: The requested resource was not found.
[API Error] 401 Unauthorized on /admin/deposits: Session expired. Please log in again.
```

### 3. Error Handling in Admin Pages

#### Pattern 1: Simple Error Display

```php
<?php
// At top of page
$api = new AdminApiClient();
$users = $api->getUsers();

if ($api->hasError()) {
    Session::set('error', $api->getLastError());
}
?>

<!-- In HTML -->
<?php if (Session::has('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <strong>Error:</strong> <?php echo htmlspecialchars(Session::get('error')); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php Session::forget('error'); ?>
<?php endif; ?>
```

#### Pattern 2: API Endpoint Error Handling

```php
<?php
// public/admin/api/endpoint.php

header('Content-Type: application/json');

$response = [
    'success' => false,
    'error' => null,
    'data' => null
];

try {
    $api = new AdminApiClient();
    
    // Make API call
    $result = $api->getUsers();
    
    if ($api->hasError()) {
        http_response_code(400);
        $response['error'] = $api->getLastError();
    } else {
        $response['success'] = true;
        $response['data'] = $result;
    }
} catch (Exception $e) {
    http_response_code(500);
    $response['error'] = 'An unexpected error occurred';
    error_log('[API Endpoint Error] ' . $e->getMessage());
}

echo json_encode($response);
?>
```

### 4. Error Types and Messages

#### Connection Errors
- **Message:** "Connection error: [details]"
- **Display:** Error alert, auto-dismiss after 5 seconds
- **Action:** User can retry

#### Validation Errors
- **Message:** Specific field errors
- **Display:** Yellow warning alert
- **Action:** User can correct input and retry

#### Authorization Errors
- **Message:** "Your session has expired. Please log in again."
- **Display:** Warning alert
- **Action:** Auto-redirect to login after 2 seconds

#### Not Found Errors
- **Message:** "The requested resource was not found."
- **Display:** Error alert
- **Action:** Redirect to list or go back

#### Server Errors
- **Message:** "Server error occurred. Please try again later or contact support."
- **Display:** Error alert
- **Action:** User can retry or contact support

#### Rate Limiting Errors
- **Message:** "Too many requests. Please wait a moment and try again."
- **Display:** Warning alert
- **Action:** User should wait and retry

### 5. Error Handling Best Practices

#### For Developers

1. **Always check for errors after API calls:**
   ```php
   $result = $api->getUsers();
   if ($api->hasError()) {
       // Handle error
   }
   ```

2. **Log detailed errors for debugging:**
   ```php
   error_log('[MyPage] API Error: ' . $api->getLastError());
   ```

3. **Provide user-friendly messages:**
   - ✅ "Validation failed: Email is required"
   - ❌ "HTTP 422: Validation error"

4. **Handle timeouts gracefully:**
   ```javascript
   if (error.name === 'AbortError') {
       ErrorAlert.show('Timeout', 'Request took too long. Please try again.', 'error');
   }
   ```

5. **Don't expose sensitive information:**
   - ✅ "Request failed"
   - ❌ "Database connection failed at 192.168.1.1"

#### For Users

- **Error messages clearly describe what went wrong**
- **Toast notifications confirm successful actions**
- **Loading indicators show that the app is working**
- **Confirmation dialogs prevent accidental destructive actions**

### 6. Testing Error Scenarios

#### Test Connection Errors
- Use browser DevTools to throttle network
- Observe timeout error after 30 seconds

#### Test Validation Errors
- Submit forms with invalid data
- Observe validation error alerts

#### Test Session Expiry
- Wait for session to timeout
- Observe auto-logout and redirect

#### Test Not Found Errors
- Access non-existent user ID
- Observe 404 error message

#### Test Server Errors
- Mock API to return 500 status
- Observe generic error message

### 7. Error Recovery Strategies

#### Automatic Recovery
- **Session timeout:** Auto-redirect to login
- **Temporary network failure:** Retry after delay
- **Rate limiting:** Suggest user to wait

#### Manual Recovery
- **Validation error:** Show field-level errors for correction
- **Conflict error:** Show details and suggest resolution
- **Not found:** Suggest going back to list

#### Support Escalation
- **Persistent errors:** Show support contact information
- **Critical errors:** Suggest contacting admin

## API Response Format

### Success Response
```json
{
    "success": true,
    "data": { ... },
    "message": "Operation completed successfully"
}
```

### Error Response
```json
{
    "success": false,
    "error": "User not found",
    "message": "The requested resource was not found",
    "code": 404,
    "errors": {
        "field_name": ["Field validation message"]
    }
}
```

## Logging and Debugging

All errors are logged to:
- **Browser Console:** For JavaScript errors
- **PHP Error Log:** For server-side errors
- **Error Alerts:** For user-facing messages

**Debug Format:**
```
[Error Type] Description: Details
[Timestamp] File:Line
```

Example:
```
[API Error] HTTP 404 on /admin/users/999: The requested resource was not found.
[2024-01-15 10:30:45] AdminApiClient.php:87
```

## Future Enhancements

- [ ] Email notifications for critical errors
- [ ] Error analytics dashboard
- [ ] Automated error recovery strategies
- [ ] Integration with error tracking service (Sentry, etc.)
- [ ] Multi-language error messages
- [ ] Contextual help for common errors

