# Login Not Found Bugfix Tasks

## Bug Condition Exploration

- [ ] **BUG-01**: Write bug condition exploration property test to verify Apache 404 error occurs when mod_rewrite is disabled
  - **Validates: Requirements 1.1, 1.2**
  - Create property test that sends POST request to `/login` and checks for Apache signature in response
  - Create property test that sends GET request to `/login` and verifies inconsistent behavior
  - Test should fail (prove bug exists) when run against current code

## Implementation Tasks

- [ ] **IMP-01**: Modify index.php to detect and handle mod_rewrite disabled scenarios
  - **Validates: Requirements 2.1, 2.2, 2.3**
  - Add request path normalization logic at beginning of index.php
  - Implement static file detection based on file extensions
  - Create serveStaticFile() helper function with proper Content-Type headers
  
- [ ] **IMP-02**: Update .htaccess with improved rewrite rules and fallback instructions
  - **Validates: Requirements 3.1, 3.2, 3.3, 3.4, 3.5**
  - Ensure .htaccess correctly handles static file extensions
  - Add comments explaining mod_rewrite requirements
  - Verify rewrite rules work for all application routes
  
- [ ] **IMP-03**: Handle direct PHP file access (login.php, register.php)
  - **Validates: Requirements 2.1, 2.2**
  - Modify login.php to redirect to routed `/login` endpoint
  - Modify register.php to redirect to routed `/register` endpoint
  - Ensure no duplicate login/register functionality exists
  
- [ ] **IMP-04**: Enhance Router error handling for consistent 404 responses
  - **Validates: Requirements 2.3, 2.4**
  - Ensure Router::dispatch() always returns application's 404 page for not-found routes
  - Add fallback for missing 404 template (return plain text response)
  - Verify no Apache signatures in error responses

## Testing Tasks

- [ ] **TEST-01**: Create property-based test for routing through index.php
  - **Validates: Requirements 2.1**
  - Test all application endpoints route through index.php regardless of Apache config
  - Test both GET and POST requests to all defined routes
  
- [ ] **TEST-02**: Create property-based test for static file serving
  - **Validates: Requirements 3.1**
  - Test static files (CSS, JS, images, fonts) are served directly with correct headers
  - Test static files don't route through index.php
  - Verify correct Content-Type headers for each file type
  
- [ ] **TEST-03**: Create property-based test for custom 404 handling
  - **Validates: Requirements 2.3, 2.4**
  - Test 404 responses come from application, not Apache
  - Test responses don't contain Apache server signature
  - Test missing 404 template returns plain text response
  
- [ ] **TEST-04**: Create integration tests for both Apache configurations
  - **Validates: All Requirements**
  - Test with Apache mod_rewrite enabled (should work as before)
  - Test with Apache mod_rewrite disabled (should work with PHP fallback)
  - Test mixed scenarios (static files + application routes)

## Deployment Tasks

- [ ] **DEPLOY-01**: Verify all tests pass before deployment
  - Run bug condition exploration test (should now pass after fixes)
  - Run all property-based tests
  - Run integration tests
  
- [ ] **DEPLOY-02**: Deploy changes to development environment
  - Apply index.php modifications
  - Update .htaccess file
  - Handle PHP file redirects
  
- [ ] **DEPLOY-03**: Validate fix in development
  - Test login with both GET and POST requests
  - Verify static files still load correctly
  - Test other application routes (dashboard, portfolio, etc.)
  
- [ ] **DEPLOY-04**: Update deployment documentation
  - Document Apache mod_rewrite requirements
  - Document PHP fallback routing behavior
  - Add troubleshooting section for routing issues