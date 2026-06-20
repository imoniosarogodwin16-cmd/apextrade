# Implementation Plan: ApexTrade PHP Frontend

## Overview

ApexTrade PHP Frontend is a server-side rendered web application that provides a complete user interface for cryptocurrency copy trading. The frontend integrates with the existing Laravel backend API using PHP 8.1+, HTML5, CSS3, and vanilla JavaScript. This implementation plan breaks down the platform into logical phases: core infrastructure, authentication, API integration, page controllers, view templates, JavaScript enhancements, security features, testing, and deployment.

## Tasks

- [x] 1. Set up project structure and core infrastructure
  - Create directory structure: config/, public/, src/, views/, logs/
  - Create public/assets subdirectories: css/, js/, js/components/
  - Create src subdirectories: Controllers/, Core/, Middleware/, Helpers/
  - Create views subdirectories: layouts/, pages/, components/, partials/
  - Create config/config.php with environment-based configuration
  - Create .env.example file with API_BASE_URL, SESSION_LIFETIME, APP_DEBUG, SSL_VERIFY
  - Create composer.json with PHP 8.1+ requirement
  - _Requirements: 19.1, 19.2, 19.3, 19.4, 19.7_

- [x] 2. Implement core components
  - [x] 2.1 Create Router component (src/Core/Router.php)
    - Implement get() and post() route registration methods
    - Implement dispatch() method with URL pattern matching
    - Implement matchPath() with parameter extraction using regex
    - Support route parameters like /traders/{id}
    - _Requirements: 14.1, 14.2_
  
  - [x] 2.2 Create Session Manager (src/Core/Session.php)
    - Implement start() with security settings (HttpOnly, Secure, SameSite=Strict)
    - Implement session timeout check (7200 seconds)
    - Implement set(), get(), has(), remove() methods
    - Implement isAuthenticated(), setAuth(), clearAuth() methods
    - Implement session ID regeneration on authentication
    - _Requirements: 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 1.8, 1.9_
  
  - [x] 2.3 Create CSRF Protection (src/Core/Csrf.php)
    - Implement generateToken() with 32+ character length using random_bytes()
    - Implement validateToken() with constant-time comparison (hash_equals)
    - Implement field() method to generate hidden input field
    - Implement metaTag() method for JavaScript access
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 3.8_
  
  - [x] 2.4 Create API Client (src/Core/ApiClient.php)
    - Implement get(), post(), put(), delete() methods
    - Implement request() method with cURL
    - Add Content-Type and Accept headers (application/json)
    - Add Authorization header with Bearer token when available
    - Implement 30-second timeout
    - Implement response parsing with success, data, error, status fields
    - Implement SSL verification when enabled
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 4.8, 4.9, 4.10_
  
  - [x] 2.5 Create View Renderer (src/Core/View.php)
    - Implement render() method with layout support
    - Implement component() method for reusable components
    - Create e() helper function for XSS escaping (htmlspecialchars)
    - Create json_escape() helper function for JSON in JavaScript
    - _Requirements: 11.1, 11.2, 11.3, 11.4, 11.5, 11.6_

- [x] 3. Implement middleware components
  - [x] 3.1 Create AuthMiddleware (src/Middleware/AuthMiddleware.php)
    - Check if user is authenticated (bearer token exists)
    - Redirect to /login if not authenticated
    - _Requirements: 1.7, 1.8, 14.4_
  
  - [x] 3.2 Create GuestMiddleware (src/Middleware/GuestMiddleware.php)
    - Check if user is authenticated
    - Redirect to /dashboard if authenticated
    - _Requirements: 14.5_
  
  - [x] 3.3 Create CsrfMiddleware (src/Middleware/CsrfMiddleware.php)
    - Validate CSRF token on POST requests
    - Return 403 if token is invalid or missing
    - _Requirements: 3.5, 3.7, 3.8_

- [x] 4. Implement helper functions
  - [x] 4.1 Create global helpers (src/Helpers/functions.php)
    - Implement config() function to read configuration values
    - Implement logError() function to log errors to file
    - Implement logInfo() function for debug logging
    - Implement handleApiError() function for API error handling
    - _Requirements: 19.1, 19.2, 19.3, 19.4, 20.1, 20.2, 20.6_
  
  - [x] 4.2 Create validation helpers (src/Helpers/validators.php)
    - Implement validateEmail() function
    - Implement validatePassword() function (min 8 characters)
    - Implement validateNumeric() function
    - Implement validateRequired() function
    - _Requirements: 2.1, 2.2, 16.1, 16.2, 16.3, 16.4_

- [x] 5. Implement authentication controller
  - [x] 5.1 Create AuthController (src/Controllers/AuthController.php)
    - Implement showLogin() method with guest middleware
    - Implement showRegister() method with guest middleware
    - Implement login() method with CSRF validation and API call
    - Implement register() method with password length validation
    - Implement logout() method with API call and session cleanup
    - Store bearer token and user data in session on success
    - Display validation errors on failure
    - _Requirements: 1.1, 1.2, 1.3, 1.10, 1.11, 1.12, 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7_


- [x] 6. Implement page controllers
  - [x] 6.1 Create DashboardController (src/Controllers/DashboardController.php)
    - Implement index() method with auth middleware
    - Fetch portfolio data from /portfolios/{userId}
    - Fetch top 5 traders from /traders with sort=roi_30d
    - Fetch top 5 markets from /markets with limit=5
    - Render dashboard view with data
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5, 10.6, 10.7_
  
  - [x] 6.2 Create TradersController (src/Controllers/TradersController.php)
    - Implement index() method with search, sort, pagination
    - Implement show() method to display trader profile
    - Fetch trader details, performance history, positions, trade history
    - Handle 404 for invalid trader IDs
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 5.7, 5.8, 5.9, 6.1, 6.2, 6.3, 6.4, 6.5, 6.6, 6.7, 6.8, 6.9_
  
  - [x] 6.3 Create PortfolioController (src/Controllers/PortfolioController.php)
    - Implement index() method to display portfolio
    - Implement copyTrader() method with validation (allocation ≥ $10, stop loss 1-50%)
    - Implement stopCopying() method with DELETE request
    - Implement adjustAllocation() method with PUT request
    - Return JSON responses for AJAX operations
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 7.7, 7.8, 7.9, 7.10, 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7, 8.8, 8.9_
  
  - [x] 6.4 Create MarketsController (src/Controllers/MarketsController.php)
    - Implement index() method with filter, search, sort, pagination
    - Support filter=gainers and filter=losers
    - Render markets view with data
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 9.5, 9.6, 9.7, 9.8_

- [x] 7. Create view layouts
  - [x] 7.1 Create main layout (views/layouts/app.php)
    - Include CSRF meta tag
    - Include CSS files (main.css, responsive.css, components.css)
    - Include navigation component
    - Display flash messages (success, errors)
    - Include toast container
    - Include JavaScript files (api.js, toast.js, modal.js, app.js)
    - _Requirements: 3.3, 14.1, 14.6, 15.3, 15.4_
  
  - [x] 7.2 Create guest layout (views/layouts/guest.php)
    - Similar to app layout but without navigation
    - Simplified header for login/register pages
    - _Requirements: 14.6_

- [x] 8. Create view components
  - [x] 8.1 Create navigation component (views/components/nav.php)
    - Logo with link to dashboard
    - Navigation links (Dashboard, Traders, Portfolio, Markets)
    - Highlight active page
    - Logout form with CSRF token
    - Hamburger menu for mobile (≤768px)
    - _Requirements: 14.1, 14.2, 14.3, 14.6, 14.7, 12.4, 12.5_
  
  - [x] 8.2 Create footer component (views/components/footer.php)
    - Copyright notice
    - Links to relevant pages
    - _Requirements: 17.4_
  
  - [x] 8.3 Create trader card component (views/components/trader-card.php)
    - Display trader avatar or initials
    - Display username, ROI, AUM, win rate, risk level
    - Risk badge with color coding
    - Link to trader profile
    - _Requirements: 5.2, 6.2_
  
  - [x] 8.4 Create copy modal component (views/components/copy-modal.php)
    - Allocation input field
    - Stop loss slider (1-50%)
    - Validation error display
    - CSRF token field
    - _Requirements: 7.1, 7.2, 7.3, 7.4_

- [x] 9. Create page views
  - [x] 9.1 Create login page (views/pages/login.php)
    - Email input with validation
    - Password input
    - CSRF token field
    - Display validation errors
    - Link to register page
    - _Requirements: 1.1, 2.1, 16.1, 16.2, 16.7, 17.7_
  
  - [x] 9.2 Create register page (views/pages/register.php)
    - Email input with validation
    - Password input with min 8 characters validation
    - CSRF token field
    - Display validation errors
    - Link to login page
    - _Requirements: 2.1, 2.2, 16.1, 16.2, 16.3, 16.7, 17.7_
  
  - [x] 9.3 Create dashboard page (views/pages/dashboard.php)
    - Portfolio summary section (total value, daily PnL)
    - Top 5 traders section with trader cards
    - Market overview section with top 5 pairs
    - _Requirements: 10.4, 10.5, 10.6, 10.7_
  
  - [x] 9.4 Create traders page (views/pages/traders.php)
    - Search input field
    - Sortable table headers
    - Trader cards or table rows
    - Pagination controls
    - _Requirements: 5.2, 5.3, 5.4, 5.5, 5.6, 5.7, 5.8, 5.9_
  
  - [x] 9.5 Create trader profile page (views/pages/trader-profile.php)
    - Trader stats (ROI, max drawdown, Sharpe ratio, win rate, avg trade duration, total trades)
    - Performance chart using Chart.js
    - Open positions table
    - Trade history table
    - Copy Trader button to open modal
    - _Requirements: 6.2, 6.4, 6.6, 6.8, 6.9_
  
  - [x] 9.6 Create portfolio page (views/pages/portfolio.php)
    - Portfolio metrics (total value, daily PnL, unrealized PnL, total profit, total fees)
    - Currently copied traders list with allocations
    - Stop copying and adjust allocation buttons
    - _Requirements: 8.2, 8.3, 8.4, 8.5, 8.6, 8.7, 8.8, 8.9_
  
  - [x] 9.7 Create markets page (views/pages/markets.php)
    - Filter tabs (All, Gainers, Losers)
    - Search input field
    - Market pairs table with sortable columns
    - Color-coded 24h change (green/red)
    - Pagination controls
    - _Requirements: 9.2, 9.3, 9.4, 9.5, 9.6, 9.7, 9.8_


- [x] 10. Implement CSS styling
  - [x] 10.1 Create main stylesheet (public/assets/css/main.css)
    - Base styles for body, typography, colors
    - Form styles with 44px minimum height for inputs
    - Button styles
    - Table styles
    - Card styles
    - Toast notification styles
    - Modal styles
    - _Requirements: 12.7, 17.6_
  
  - [x] 10.2 Create responsive stylesheet (public/assets/css/responsive.css)
    - Mobile layout (≤768px): hamburger menu, stacked columns
    - Tablet layout (769-1024px): 2-column grid
    - Desktop layout (>1024px): 3-column grid
    - Touch-friendly inputs on mobile (44px height)
    - Horizontal scrolling for tables on mobile
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5, 12.6, 12.7_
  
  - [x] 10.3 Create component stylesheet (public/assets/css/components.css)
    - Navigation styles
    - Trader card styles
    - Modal styles
    - Toast styles
    - Pagination styles
    - _Requirements: All component styling_

- [x] 11. Implement JavaScript components
  - [x] 11.1 Create API client (public/assets/js/api.js)
    - Implement Api class with request() method
    - Support GET, POST, PUT, DELETE methods
    - Include CSRF token from meta tag
    - Handle fetch errors
    - _Requirements: 4.1, 4.2, 4.3_
  
  - [x] 11.2 Create toast component (public/assets/js/components/toast.js)
    - Implement Toast class with show() method
    - Support success and error types
    - Auto-dismiss after 3 seconds
    - Create toast container dynamically
    - _Requirements: 13.1, 13.3_
  
  - [x] 11.3 Create modal component (public/assets/js/components/modal.js)
    - Implement Modal class with open() and close() methods
    - Support Escape key to close
    - Support backdrop click to close
    - Prevent body scroll when open
    - _Requirements: 7.10, 17.2, 17.3_
  
  - [x] 11.4 Create table component (public/assets/js/components/table.js)
    - Implement sortable table headers
    - Toggle sort direction on click
    - Update URL with sort parameters
    - _Requirements: 5.5, 5.6_
  
  - [x] 11.5 Create main app script (public/assets/js/app.js)
    - Copy trader form submission handler
    - Form validation and error display
    - Hamburger menu toggle
    - Table sorting handlers
    - Display success/error messages from session
    - _Requirements: 7.5, 7.6, 7.7, 12.4, 12.5, 13.6, 16.5_

- [x] 12. Implement entry point and routing
  - [x] 12.1 Create entry point (public/index.php)
    - Start session
    - Set security headers (CSP, X-Content-Type-Options, X-Frame-Options, X-XSS-Protection)
    - Initialize API client
    - Initialize router
    - Define all routes (GET and POST)
    - Dispatch request
    - _Requirements: All routing requirements_
  
  - [x] 12.2 Define application routes
    - GET / → redirect to login or dashboard
    - GET /login → showLogin
    - POST /login → login
    - GET /register → showRegister
    - POST /register → register
    - POST /logout → logout
    - GET /dashboard → dashboard index
    - GET /traders → traders index
    - GET /traders/{id} → trader profile
    - GET /portfolio → portfolio index
    - POST /portfolio/copy → copy trader
    - POST /portfolio/stop/{copyId} → stop copying
    - POST /portfolio/adjust/{copyId} → adjust allocation
    - GET /markets → markets index
    - _Requirements: 14.1, 14.2, 14.3, 14.4, 14.5_


- [x] 13. Implement error handling and logging
  - [x] 13.1 Create error handlers
    - Set up PHP error handler to log errors
    - Create 404 error page
    - Create 500 error page
    - Implement handleApiError() for API failures
    - _Requirements: 13.1, 13.4, 13.5, 20.1, 20.2_
  
  - [x] 13.2 Implement logging system
    - Create log directory outside public root
    - Implement log rotation (10MB max)
    - Log authentication failures with email and timestamp
    - Log API errors with endpoint, status code, error message
    - Only display detailed errors in debug mode
    - _Requirements: 19.5, 19.6, 20.1, 20.2, 20.3, 20.4, 20.5, 20.6, 20.7_

- [x] 14. Implement accessibility features
  - [x] 14.1 Add ARIA attributes
    - Add alt text to all images
    - Add ARIA labels to interactive elements without text labels
    - Associate error messages with inputs using aria-describedby
    - Use semantic HTML (header, nav, main, footer, article, section)
    - _Requirements: 17.1, 17.2, 17.4, 17.5, 17.7_
  
  - [x] 14.2 Implement keyboard navigation
    - Ensure all interactive elements are keyboard accessible
    - Add visible focus indicators
    - Test Tab key navigation
    - _Requirements: 17.2, 17.3_
  
  - [x] 14.3 Verify color contrast
    - Ensure all text meets WCAG AA standards (4.5:1 ratio)
    - Test with color contrast checker
    - _Requirements: 17.6_

- [x] 15. Testing tasks
  - [x] 15.1 Write property test for Property 1: Login API Request Format
    - **Property 1: Login API Request Format**
    - **Feature: apextrade-php-frontend, Property 1: Login API Request Format**
    - Generate random valid email/password combinations
    - Verify POST request to /auth/login with Content-Type application/json
    - _Validates: Requirements 1.1, 4.1_
  
  - [x] 15.2 Write property test for Property 2: Bearer Token Storage on Authentication
    - **Property 2: Bearer Token Storage on Authentication**
    - **Feature: apextrade-php-frontend, Property 2: Bearer Token Storage on Authentication**
    - Generate random successful auth responses
    - Verify bearer token is stored in session
    - _Validates: Requirements 1.2, 2.4_
  
  - [x] 15.3 Write property test for Property 3: Session ID Regeneration on Authentication
    - **Property 3: Session ID Regeneration on Authentication**
    - **Feature: apextrade-php-frontend, Property 3: Session ID Regeneration on Authentication**
    - Capture session ID before and after authentication
    - Verify session IDs differ
    - _Validates: Requirement 1.3_
  
  - [x] 15.4 Write property test for Property 4: Session Cookie Security Flags
    - **Property 4: Session Cookie Security Flags**
    - **Feature: apextrade-php-frontend, Property 4: Session Cookie Security Flags**
    - Verify HttpOnly, Secure, and SameSite=Strict flags are set
    - _Validates: Requirements 1.4, 1.5, 1.6_
  
  - [x] 15.5 Write property test for Property 5: Authentication Check for Protected Pages
    - **Property 5: Authentication Check for Protected Pages**
    - **Feature: apextrade-php-frontend, Property 5: Authentication Check for Protected Pages**
    - Test access to protected pages without bearer token
    - Verify redirect to /login
    - _Validates: Requirements 1.7, 1.8_
  
  - [x] 15.6 Write property test for Property 6: Logout Session Cleanup
    - **Property 6: Logout Session Cleanup**
    - **Feature: apextrade-php-frontend, Property 6: Logout Session Cleanup**
    - Test logout process
    - Verify session destroyed and bearer token removed
    - Verify POST to /auth/logout
    - _Validates: Requirements 1.10, 1.11_
  
  - [x] 15.7 Write property test for Property 7: Email Format Validation
    - **Property 7: Email Format Validation**
    - **Feature: apextrade-php-frontend, Property 7: Email Format Validation**
    - Generate random valid and invalid email strings
    - Verify validation correctly accepts/rejects
    - _Validates: Requirements 2.1, 16.2_
  
  - [x] 15.8 Write property test for Property 8: CSRF Token Generation Length
    - **Property 8: CSRF Token Generation Length**
    - **Feature: apextrade-php-frontend, Property 8: CSRF Token Generation Length**
    - Generate 100+ CSRF tokens
    - Verify all meet minimum 32-character length
    - _Validates: Requirement 3.4_
  
  - [x] 15.9 Write property test for Property 9: CSRF Token Inclusion in Forms
    - **Property 9: CSRF Token Inclusion in Forms**
    - **Feature: apextrade-php-frontend, Property 9: CSRF Token Inclusion in Forms**
    - Render forms and verify CSRF token in hidden field and meta tag
    - _Validates: Requirements 3.2, 3.3_
  
  - [x] 15.10 Write property test for Property 10: CSRF Token Validation
    - **Property 10: CSRF Token Validation**
    - **Feature: apextrade-php-frontend, Property 10: CSRF Token Validation**
    - Test POST with missing/invalid CSRF token
    - Verify 403 response
    - _Validates: Requirements 3.5, 3.7, 3.8_
  
  - [x] 15.11 Write property test for Property 11: API Request Headers
    - **Property 11: API Request Headers**
    - **Feature: apextrade-php-frontend, Property 11: API Request Headers**
    - Test API requests with and without bearer token
    - Verify Content-Type, Accept, Authorization headers
    - _Validates: Requirements 4.1, 4.2, 4.3_
  
  - [x] 15.12 Write property test for Property 12: API Response Parsing
    - **Property 12: API Response Parsing**
    - **Feature: apextrade-php-frontend, Property 12: API Response Parsing**
    - Generate various API responses
    - Verify parsing returns success, data, error, status fields
    - _Validates: Requirements 4.6, 4.9_
  
  - [x] 15.13 Write property test for Property 13: API Success Status Determination
    - **Property 13: API Success Status Determination**
    - **Feature: apextrade-php-frontend, Property 13: API Success Status Determination**
    - Test various HTTP status codes (200-299, 400, 401, 500)
    - Verify success flag correctly set
    - _Validates: Requirements 4.7, 4.8_
  
  - [x] 15.14 Write property test for Property 14: Trader Display Completeness
    - **Property 14: Trader Display Completeness**
    - **Feature: apextrade-php-frontend, Property 14: Trader Display Completeness**
    - Generate trader data
    - Verify username, ROI, AUM, win rate, risk level are displayed
    - _Validates: Requirement 5.2_
  
  - [x] 15.15 Write property test for Property 15: XSS Prevention Through Output Escaping
    - **Property 15: XSS Prevention Through Output Escaping**
    - **Feature: apextrade-php-frontend, Property 15: XSS Prevention Through Output Escaping**
    - Generate strings with HTML/JavaScript injection attempts
    - Verify all are properly escaped using e() and json_escape()
    - _Validates: Requirements 11.1, 11.2, 11.3, 11.4, 11.5, 11.6_
  
  - [x] 15.16 Write property test for Property 16: Copy Trading Allocation Validation
    - **Property 16: Copy Trading Allocation Validation**
    - **Feature: apextrade-php-frontend, Property 16: Copy Trading Allocation Validation**
    - Test allocation values < 10, = 10, > 10
    - Verify validation error displayed for < 10
    - _Validates: Requirement 7.2_
  
  - [x] 15.17 Write property test for Property 17: Stop Loss Percentage Validation
    - **Property 17: Stop Loss Percentage Validation**
    - **Feature: apextrade-php-frontend, Property 17: Stop Loss Percentage Validation**
    - Test stop loss values < 1, 1-50, > 50
    - Verify validation errors for out-of-range values
    - _Validates: Requirements 7.3, 7.4_
  
  - [x] 15.18 Write property test for Property 18: Market Pair Color Coding
    - **Property 18: Market Pair Color Coding**
    - **Feature: apextrade-php-frontend, Property 18: Market Pair Color Coding**
    - Generate market pairs with positive/negative/zero 24h changes
    - Verify green color for positive, red for negative
    - _Validates: Requirements 9.3, 9.4_
  
  - [x] 15.19 Write property test for Property 19: Portfolio Data Display
    - **Property 19: Portfolio Data Display**
    - **Feature: apextrade-php-frontend, Property 19: Portfolio Data Display**
    - Generate portfolio data
    - Verify total value, daily PnL, unrealized PnL, total profit, total fees displayed
    - _Validates: Requirement 8.2_
  
  - [x] 15.20 Write property test for Property 20: Dashboard Data Aggregation
    - **Property 20: Dashboard Data Aggregation**
    - **Feature: apextrade-php-frontend, Property 20: Dashboard Data Aggregation**
    - Verify dashboard requests portfolio, top traders, and markets
    - Verify correct API endpoints and parameters
    - _Validates: Requirements 10.1, 10.2, 10.3_
  
  - [x] 15.21 Write property test for Property 21: Form Validation Error Display
    - **Property 21: Form Validation Error Display**
    - **Feature: apextrade-php-frontend, Property 21: Form Validation Error Display**
    - Submit forms with API validation errors
    - Verify field-specific error messages displayed
    - _Validates: Requirements 2.6, 13.2, 16.7_
  
  - [x] 15.22 Write property test for Property 22: Required Field Validation
    - **Property 22: Required Field Validation**
    - **Feature: apextrade-php-frontend, Property 22: Required Field Validation**
    - Submit forms with empty required fields
    - Verify error messages displayed
    - _Validates: Requirement 16.1_
  
  - [x] 15.23 Write property test for Property 23: Password Length Validation
    - **Property 23: Password Length Validation**
    - **Feature: apextrade-php-frontend, Property 23: Password Length Validation**
    - Test passwords of various lengths (0-20 characters)
    - Verify error for passwords < 8 characters
    - _Validates: Requirement 16.3_
  
  - [x] 15.24 Write property test for Property 24: Validation Error Removal
    - **Property 24: Validation Error Removal**
    - **Feature: apextrade-php-frontend, Property 24: Validation Error Removal**
    - Display validation error, then correct input
    - Verify error message removed
    - _Validates: Requirement 16.5_
  
  - [x] 15.25 Write property test for Property 25: Numeric Field Validation
    - **Property 25: Numeric Field Validation**
    - **Feature: apextrade-php-frontend, Property 25: Numeric Field Validation**
    - Enter non-numeric values in numeric fields
    - Verify validation error displayed
    - _Validates: Requirement 16.4_
  
  - [x] 15.26 Write property test for Property 26: Navigation Menu Authentication State
    - **Property 26: Navigation Menu Authentication State**
    - **Feature: apextrade-php-frontend, Property 26: Navigation Menu Authentication State**
    - Navigate to different pages
    - Verify corresponding menu item highlighted
    - _Validates: Requirement 14.3_
  
  - [x] 15.27 Write property test for Property 27: Unauthenticated Access Redirect
    - **Property 27: Unauthenticated Access Redirect**
    - **Feature: apextrade-php-frontend, Property 27: Unauthenticated Access Redirect**
    - Attempt to access authenticated pages without login
    - Verify redirect to /login
    - _Validates: Requirement 14.4_
  
  - [x] 15.28 Write property test for Property 28: Authenticated User Login Page Redirect
    - **Property 28: Authenticated User Login Page Redirect**
    - **Feature: apextrade-php-frontend, Property 28: Authenticated User Login Page Redirect**
    - Access login/register while authenticated
    - Verify redirect to /dashboard
    - _Validates: Requirement 14.5_
  
  - [x] 15.29 Write property test for Property 29: Configuration Reading
    - **Property 29: Configuration Reading**
    - **Feature: apextrade-php-frontend, Property 29: Configuration Reading**
    - Test reading config values with and without environment variables
    - Verify secure defaults used when not set
    - _Validates: Requirements 19.1, 19.2, 19.3, 19.4, 19.7_
  
  - [x] 15.30 Write property test for Property 30: Error Logging
    - **Property 30: Error Logging**
    - **Feature: apextrade-php-frontend, Property 30: Error Logging**
    - Trigger API errors and PHP errors
    - Verify logged to file with timestamp, endpoint, status, error message
    - _Validates: Requirements 20.1, 20.2, 20.6_
  
  - [x] 15.31 Write property test for Property 31: Debug Mode Error Display
    - **Property 31: Debug Mode Error Display**
    - **Feature: apextrade-php-frontend, Property 31: Debug Mode Error Display**
    - Test errors with debug mode on/off
    - Verify detailed errors shown only when debug=true
    - _Validates: Requirements 19.5, 19.6, 20.3, 20.4_
  
  - [x] 15.32 Write property test for Property 32: Trader Profile Data Completeness
    - **Property 32: Trader Profile Data Completeness**
    - **Feature: apextrade-php-frontend, Property 32: Trader Profile Data Completeness**
    - Load trader profile page
    - Verify all data displayed (ROI, max drawdown, Sharpe, win rate, avg duration, total trades, chart, positions, history)
    - _Validates: Requirements 6.2, 6.4, 6.6, 6.8_
  
  - [x] 15.33 Write property test for Property 33: Success Notification Display
    - **Property 33: Success Notification Display**
    - **Feature: apextrade-php-frontend, Property 33: Success Notification Display**
    - Perform successful operations
    - Verify success toast displayed
    - _Validates: Requirement 13.3_
  
  - [x] 15.34 Write property test for Property 34: API Error Notification
    - **Property 34: API Error Notification**
    - **Feature: apextrade-php-frontend, Property 34: API Error Notification**
    - Trigger network errors
    - Verify error toast displayed
    - _Validates: Requirement 13.1_
  
  - [x] 15.35 Write property test for Property 35: Unauthorized Response Redirect
    - **Property 35: Unauthorized Response Redirect**
    - **Feature: apextrade-php-frontend, Property 35: Unauthorized Response Redirect**
    - Receive 401 response from API
    - Verify redirect to /login
    - _Validates: Requirement 13.4_
  
  - [x] 15.36 Write property test for Property 36: Table Sorting
    - **Property 36: Table Sorting**
    - **Feature: apextrade-php-frontend, Property 36: Table Sorting**
    - Click sortable column headers
    - Verify sort direction toggles
    - _Validates: Requirements 5.5, 5.6_
  
  - [x] 15.37 Write property test for Property 37: Modal Escape Key Closure
    - **Property 37: Modal Escape Key Closure**
    - **Feature: apextrade-php-frontend, Property 37: Modal Escape Key Closure**
    - Open modal, press Escape or click backdrop
    - Verify modal closes
    - _Validates: Requirement 7.10_
  
  - [x] 15.38 Write property test for Property 38: Pagination Control Navigation
    - **Property 38: Pagination Control Navigation**
    - **Feature: apextrade-php-frontend, Property 38: Pagination Control Navigation**
    - Click pagination controls
    - Verify correct API request for page
    - _Validates: Requirements 5.8, 5.9_

- [x] 16. Checkpoint - Ensure all tests pass
  - Run all property tests (minimum 100 iterations per test)
  - Verify all tests pass
  - Ask the user if questions arise

- [x] 17. Deployment configuration
  - [x] 17.1 Create Apache configuration (.htaccess)
    - URL rewriting to index.php
    - HTTPS redirection
    - Security headers
    - Deny access to hidden files
    - _Requirements: 18.1, 18.2, 18.3, 18.4_
  
  - [x] 17.2 Create Nginx configuration (nginx.conf example)
    - Server block with SSL
    - URL rewriting to index.php
    - Security headers
    - FastCGI PHP configuration
    - _Requirements: 18.1, 18.2, 18.3, 18.4_
  
  - [x] 17.3 Create .env.example file
    - API_BASE_URL example
    - SESSION_LIFETIME default
    - APP_DEBUG default (false)
    - SSL_VERIFY default (true)
    - _Requirements: 19.1, 19.2, 19.3, 19.4, 19.7_
  
  - [x] 17.4 Create README.md
    - Project description
    - Requirements (PHP 8.1+, cURL extension)
    - Installation instructions
    - Configuration guide
    - Deployment instructions
    - _Requirements: Implementation setup_


- [x] 18. Browser compatibility testing
  - [x] 18.1 Test in Chrome 90+
    - Verify all features work correctly
    - _Requirements: 18.1_
  
  - [x] 18.2 Test in Firefox 88+
    - Verify all features work correctly
    - _Requirements: 18.2_
  
  - [x] 18.3 Test in Safari 14+
    - Verify all features work correctly
    - _Requirements: 18.3_
  
  - [x] 18.4 Test in Edge 90+
    - Verify all features work correctly
    - _Requirements: 18.4_

- [x] 19. Final checkpoint - Ensure all tests pass and deployment is ready
  - Verify all property tests pass
  - Verify browser compatibility
  - Verify accessibility compliance
  - Verify security headers are set
  - Verify responsive design on mobile/tablet/desktop
  - Ask the user if questions arise

## Notes

- Each task references specific requirements for traceability
- Property tests validate universal correctness properties with minimum 100 iterations
- All user input must be escaped using e() or json_escape() to prevent XSS
- All forms must include CSRF tokens
- Session cookies must have HttpOnly, Secure, and SameSite=Strict flags
- API requests must include Authorization header with bearer token when available
- Error logging should not expose sensitive information in production (debug=false)
- Responsive design uses mobile-first approach with breakpoints at 768px and 1024px
- Browser compatibility targets Chrome 90+, Firefox 88+, Safari 14+, Edge 90+

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1"] },
    { "id": 1, "tasks": ["2.1", "2.2", "2.3", "2.4", "2.5"] },
    { "id": 2, "tasks": ["3.1", "3.2", "3.3", "4.1", "4.2"] },
    { "id": 3, "tasks": ["5.1", "6.1", "6.2", "6.3", "6.4"] },
    { "id": 4, "tasks": ["7.1", "7.2", "8.1", "8.2", "8.3", "8.4"] },
    { "id": 5, "tasks": ["9.1", "9.2", "9.3", "9.4", "9.5", "9.6", "9.7"] },
    { "id": 6, "tasks": ["10.1", "10.2", "10.3", "11.1", "11.2", "11.3", "11.4", "11.5"] },
    { "id": 7, "tasks": ["12.1", "12.2", "13.1", "13.2"] },
    { "id": 8, "tasks": ["14.1", "14.2", "14.3"] },
    { "id": 9, "tasks": ["15.1", "15.2", "15.3", "15.4", "15.5", "15.6", "15.7", "15.8", "15.9", "15.10", "15.11", "15.12", "15.13", "15.14", "15.15", "15.16", "15.17", "15.18", "15.19", "15.20"] },
    { "id": 10, "tasks": ["15.21", "15.22", "15.23", "15.24", "15.25", "15.26", "15.27", "15.28", "15.29", "15.30", "15.31", "15.32", "15.33", "15.34", "15.35", "15.36", "15.37", "15.38"] },
    { "id": 11, "tasks": ["16"] },
    { "id": 12, "tasks": ["17.1", "17.2", "17.3", "17.4", "18.1", "18.2", "18.3", "18.4"] },
    { "id": 13, "tasks": ["19"] }
  ]
}
```
