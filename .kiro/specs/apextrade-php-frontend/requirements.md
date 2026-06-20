# Requirements Document

## Introduction

The ApexTrade PHP Frontend is a server-side rendered web application that provides a complete user interface for cryptocurrency copy trading. The frontend integrates with the existing Laravel backend API using PHP, HTML5, CSS3, and vanilla JavaScript. The system enables users to authenticate, discover traders, manage portfolios, execute copy trading operations, and monitor real-time market data through a responsive web interface.

## Glossary

- **Frontend_Application**: The PHP-based web application that renders HTML pages and handles user interactions
- **Laravel_API**: The existing Laravel backend REST API that provides data and business logic
- **API_Client**: The PHP cURL-based HTTP client that communicates with the Laravel API
- **Session_Manager**: The PHP session handler that manages user authentication state
- **CSRF_Protection**: The Cross-Site Request Forgery protection mechanism using secure tokens
- **View_Renderer**: The PHP component that renders HTML templates with data
- **User**: An authenticated person using the Frontend Application
- **Trader**: A cryptocurrency trader whose trades can be copied by Users
- **Portfolio**: A User's collection of copied Traders and allocation data
- **Copy**: A relationship where a User allocates funds to mirror a Trader's positions
- **Market_Pair**: A cryptocurrency trading pair (e.g., BTC/USDT)
- **Allocation**: The amount of funds a User commits to copying a Trader
- **Stop_Loss**: A percentage threshold at which copying automatically stops to limit losses
- **Bearer_Token**: A JWT authentication token provided by the Laravel API
- **XSS**: Cross-Site Scripting attack vector
- **Authenticated_User**: A User who has successfully logged in with valid credentials

## Requirements

### Requirement 1: Authentication and Session Management

**User Story:** As a User, I want to securely log in and maintain my session, so that I can access my portfolio and trading features without re-authenticating on every page.

#### Acceptance Criteria

1. WHEN a User submits valid credentials via the login form, THE Frontend_Application SHALL send a POST request to the Laravel_API /auth/login endpoint
2. WHEN the Laravel_API returns a successful authentication response, THE Frontend_Application SHALL store the Bearer_Token in the Session_Manager
3. WHEN the Laravel_API returns a successful authentication response, THE Session_Manager SHALL regenerate the session ID
4. WHEN a User's session is created, THE Session_Manager SHALL set the session cookie with HttpOnly flag enabled
5. WHEN a User's session is created, THE Session_Manager SHALL set the session cookie with Secure flag enabled
6. WHEN a User's session is created, THE Session_Manager SHALL set the session cookie with SameSite attribute set to Strict
7. WHEN a User accesses an authenticated page, THE Frontend_Application SHALL verify the presence of a valid Bearer_Token in the Session_Manager
8. IF no valid Bearer_Token exists in the Session_Manager, THEN THE Frontend_Application SHALL redirect the User to the login page
9. WHEN a User's session has been inactive for more than 7200 seconds, THE Session_Manager SHALL destroy the session
10. WHEN a User clicks the logout button, THE Frontend_Application SHALL send a POST request to the Laravel_API /auth/logout endpoint
11. WHEN logout is successful, THE Session_Manager SHALL destroy the session and remove the Bearer_Token
12. WHEN logout is successful, THE Frontend_Application SHALL redirect the User to the login page

### Requirement 2: User Registration

**User Story:** As a new User, I want to create an account, so that I can start copy trading on the platform.

#### Acceptance Criteria

1. WHEN a User submits the registration form with email and password, THE Frontend_Application SHALL validate that the email format is valid
2. WHEN a User submits the registration form, THE Frontend_Application SHALL validate that the password is not empty
3. WHEN registration input is valid, THE Frontend_Application SHALL send a POST request to the Laravel_API /auth/register endpoint
4. WHEN the Laravel_API returns a successful registration response, THE Frontend_Application SHALL store the Bearer_Token in the Session_Manager
5. WHEN registration is successful, THE Frontend_Application SHALL redirect the User to the dashboard page
6. IF the Laravel_API returns a validation error, THEN THE Frontend_Application SHALL display field-specific error messages to the User
7. IF the Laravel_API returns a duplicate email error, THEN THE Frontend_Application SHALL display an error message indicating the email is already registered

### Requirement 3: CSRF Protection

**User Story:** As a User, I want my form submissions to be protected from CSRF attacks, so that malicious sites cannot perform actions on my behalf.

#### Acceptance Criteria

1. WHEN a page containing a form is rendered, THE CSRF_Protection SHALL generate a unique cryptographic token
2. WHEN a form is rendered, THE Frontend_Application SHALL include the CSRF token as a hidden input field
3. WHEN a page is rendered, THE Frontend_Application SHALL include the CSRF token in a meta tag for JavaScript access
4. THE CSRF_Protection SHALL generate tokens with a minimum length of 32 characters
5. WHEN a form is submitted via POST, THE Frontend_Application SHALL validate the submitted CSRF token against the Session_Manager stored token
6. WHEN validating CSRF tokens, THE CSRF_Protection SHALL use constant-time comparison to prevent timing attacks
7. IF a submitted CSRF token does not match the session token, THEN THE Frontend_Application SHALL return an HTTP 403 response
8. IF a CSRF token is missing from a POST request, THEN THE Frontend_Application SHALL return an HTTP 403 response

### Requirement 4: API Communication

**User Story:** As the Frontend Application, I need to communicate with the Laravel API securely and reliably, so that I can retrieve and update data.

#### Acceptance Criteria

1. WHEN making an API request, THE API_Client SHALL include the Content-Type header set to application/json
2. WHEN making an API request, THE API_Client SHALL include the Accept header set to application/json
3. WHEN a Bearer_Token is available, THE API_Client SHALL include the Authorization header with the Bearer_Token
4. WHEN an API request takes longer than 30 seconds, THE API_Client SHALL terminate the request and return a timeout error
5. WHEN an API request fails due to a network error, THE API_Client SHALL return an error response with success flag set to false
6. WHEN the Laravel_API returns a response, THE API_Client SHALL parse the JSON response body
7. WHEN the Laravel_API returns an HTTP status code between 200 and 299, THE API_Client SHALL set the success flag to true
8. WHEN the Laravel_API returns an HTTP status code outside 200-299 range, THE API_Client SHALL set the success flag to false
9. THE API_Client SHALL return a response object containing success, data, error, and status fields
10. WHERE SSL verification is enabled, THE API_Client SHALL verify SSL certificates when making HTTPS requests

### Requirement 5: Trader Discovery and Display

**User Story:** As a User, I want to browse and search for traders, so that I can find profitable traders to copy.

#### Acceptance Criteria

1. WHEN a User accesses the traders page, THE Frontend_Application SHALL request trader data from the Laravel_API /traders endpoint
2. WHEN displaying traders, THE Frontend_Application SHALL show each trader's username, ROI, AUM, win rate, and risk level
3. WHEN a User enters text in the search field, THE Frontend_Application SHALL send a search query to the Laravel_API /traders/search endpoint
4. WHEN search results are returned, THE Frontend_Application SHALL display matching traders
5. WHEN a User clicks a column header in the trader table, THE Frontend_Application SHALL sort traders by that column
6. WHEN a User clicks a sorted column header again, THE Frontend_Application SHALL reverse the sort direction
7. WHEN a User clicks on a trader card, THE Frontend_Application SHALL navigate to the trader profile page
8. WHEN the Laravel_API returns paginated trader data, THE Frontend_Application SHALL display pagination controls
9. WHEN a User clicks a pagination control, THE Frontend_Application SHALL request the corresponding page from the Laravel_API

### Requirement 6: Trader Profile Display

**User Story:** As a User, I want to view detailed information about a trader, so that I can make informed decisions about copying them.

#### Acceptance Criteria

1. WHEN a User navigates to a trader profile page, THE Frontend_Application SHALL request trader details from the Laravel_API /traders/{id} endpoint
2. WHEN displaying a trader profile, THE Frontend_Application SHALL show the trader's total ROI, max drawdown, Sharpe ratio, win rate, average trade duration, and total trades
3. WHEN displaying a trader profile, THE Frontend_Application SHALL request performance history from the Laravel_API /traders/{id}/performance endpoint
4. WHEN performance history is received, THE Frontend_Application SHALL render a line chart showing the trader's equity curve
5. WHEN displaying a trader profile, THE Frontend_Application SHALL request open positions from the Laravel_API /traders/{id}/positions endpoint
6. WHEN open positions are received, THE Frontend_Application SHALL display a table with pair, side, entry price, current price, and PnL
7. WHEN displaying a trader profile, THE Frontend_Application SHALL request trade history from the Laravel_API /traders/{id}/history endpoint
8. WHEN trade history is received, THE Frontend_Application SHALL display a table with pair, side, entry price, exit price, PnL, and trade duration
9. WHEN a User clicks the Copy Trader button, THE Frontend_Application SHALL open the copy trader modal

### Requirement 7: Copy Trading Operations

**User Story:** As a User, I want to copy a trader by allocating funds and setting risk parameters, so that I can automatically mirror their trades.

#### Acceptance Criteria

1. WHEN a User opens the copy trader modal, THE Frontend_Application SHALL display input fields for allocation and stop loss percentage
2. WHEN a User enters an allocation amount less than 10, THE Frontend_Application SHALL display a validation error message
3. WHEN a User enters a stop loss percentage less than 1, THE Frontend_Application SHALL display a validation error message
4. WHEN a User enters a stop loss percentage greater than 50, THE Frontend_Application SHALL display a validation error message
5. WHEN a User submits the copy trader form with valid data, THE Frontend_Application SHALL send a POST request to the Laravel_API /copies endpoint
6. WHEN the Laravel_API returns a successful copy response, THE Frontend_Application SHALL close the modal and display a success notification
7. WHEN the Laravel_API returns a successful copy response, THE Frontend_Application SHALL update the portfolio display with the new copy relationship
8. IF the Laravel_API returns an insufficient funds error, THEN THE Frontend_Application SHALL display an error message indicating insufficient portfolio value
9. IF the Laravel_API returns an already copying error, THEN THE Frontend_Application SHALL display an error message indicating the User is already copying this Trader
10. WHEN a User clicks outside the modal or presses Escape, THE Frontend_Application SHALL close the copy trader modal

### Requirement 8: Portfolio Management

**User Story:** As a User, I want to view my portfolio and manage my copied traders, so that I can track my performance and adjust allocations.

#### Acceptance Criteria

1. WHEN a User accesses the portfolio page, THE Frontend_Application SHALL request portfolio data from the Laravel_API /portfolios/{userId} endpoint
2. WHEN displaying the portfolio, THE Frontend_Application SHALL show total portfolio value, daily PnL, unrealized PnL, total profit, and total fees paid
3. WHEN displaying the portfolio, THE Frontend_Application SHALL show a list of currently copied traders with their allocations and performance
4. WHEN a User clicks the Stop Copying button for a trader, THE Frontend_Application SHALL send a DELETE request to the Laravel_API /copies/{copyId} endpoint
5. WHEN the Laravel_API returns a successful stop copying response, THE Frontend_Application SHALL remove the trader from the copied traders list
6. WHEN the Laravel_API returns a successful stop copying response, THE Frontend_Application SHALL update the portfolio total value
7. WHEN a User clicks the Adjust Allocation button, THE Frontend_Application SHALL open a modal with allocation adjustment controls
8. WHEN a User submits an allocation adjustment, THE Frontend_Application SHALL send a PUT request to the Laravel_API /copies/{copyId} endpoint
9. WHEN the Laravel_API returns a successful allocation adjustment response, THE Frontend_Application SHALL update the displayed allocation for that trader

### Requirement 9: Market Data Display

**User Story:** As a User, I want to view cryptocurrency market data and prices, so that I can monitor market conditions.

#### Acceptance Criteria

1. WHEN a User accesses the markets page, THE Frontend_Application SHALL request market data from the Laravel_API /markets endpoint
2. WHEN displaying market data, THE Frontend_Application SHALL show each Market_Pair's symbol, current price, 24-hour change percentage, volume, and market cap
3. WHEN a Market_Pair has a positive 24-hour change, THE Frontend_Application SHALL display the change percentage in green color
4. WHEN a Market_Pair has a negative 24-hour change, THE Frontend_Application SHALL display the change percentage in red color
5. WHEN a User clicks the Gainers filter tab, THE Frontend_Application SHALL request market data with filter parameter set to gainers
6. WHEN a User clicks the Losers filter tab, THE Frontend_Application SHALL request market data with filter parameter set to losers
7. WHEN a User enters text in the market search field, THE Frontend_Application SHALL filter displayed Market_Pairs by symbol or name
8. WHEN a User clicks a Market_Pair row, THE Frontend_Application SHALL navigate to the detailed market view

### Requirement 10: Dashboard Overview

**User Story:** As a User, I want to see an overview dashboard, so that I can quickly assess my portfolio status and market opportunities.

#### Acceptance Criteria

1. WHEN a User accesses the dashboard page, THE Frontend_Application SHALL request portfolio data from the Laravel_API /portfolios/{userId} endpoint
2. WHEN a User accesses the dashboard page, THE Frontend_Application SHALL request top traders data from the Laravel_API /traders endpoint with sort parameter set to roi_30d
3. WHEN a User accesses the dashboard page, THE Frontend_Application SHALL request market data from the Laravel_API /markets endpoint with limit parameter set to 5
4. WHEN displaying the dashboard, THE Frontend_Application SHALL show a portfolio summary section with total value and daily PnL
5. WHEN displaying the dashboard, THE Frontend_Application SHALL show a top performing traders section with the top 5 traders by 30-day ROI
6. WHEN displaying the dashboard, THE Frontend_Application SHALL show a market overview section with the top 5 Market_Pairs
7. WHEN a User clicks on a trader card in the dashboard, THE Frontend_Application SHALL navigate to that trader's profile page

### Requirement 11: XSS Prevention

**User Story:** As a User, I want my data to be displayed securely, so that malicious scripts cannot be injected into the pages I view.

#### Acceptance Criteria

1. WHEN rendering user-generated content, THE View_Renderer SHALL escape all HTML special characters
2. THE View_Renderer SHALL use UTF-8 encoding when escaping content
3. THE View_Renderer SHALL escape quotes in user-generated content
4. WHEN rendering data in HTML attributes, THE View_Renderer SHALL escape the data using htmlspecialchars function
5. WHEN rendering JSON data for JavaScript, THE View_Renderer SHALL use json_encode with appropriate flags to prevent XSS
6. THE Frontend_Application SHALL apply HTML escaping to all data received from the Laravel_API before rendering

### Requirement 12: Responsive Design

**User Story:** As a User, I want the application to work on different screen sizes, so that I can access it from my desktop, tablet, or mobile device.

#### Acceptance Criteria

1. WHEN the browser viewport width is 768 pixels or less, THE Frontend_Application SHALL display a mobile-optimized layout
2. WHEN the browser viewport width is between 769 and 1024 pixels, THE Frontend_Application SHALL display a tablet-optimized layout
3. WHEN the browser viewport width is greater than 1024 pixels, THE Frontend_Application SHALL display a desktop layout
4. WHEN the viewport width is 768 pixels or less, THE Frontend_Application SHALL collapse the navigation menu into a hamburger icon
5. WHEN a User taps the hamburger icon, THE Frontend_Application SHALL expand the navigation menu
6. WHEN displaying tables on mobile devices, THE Frontend_Application SHALL stack table columns vertically or enable horizontal scrolling
7. WHEN displaying forms on mobile devices, THE Frontend_Application SHALL ensure form inputs are touch-friendly with minimum height of 44 pixels

### Requirement 13: Error Handling and User Feedback

**User Story:** As a User, I want to receive clear feedback about my actions and any errors, so that I understand what happened and what to do next.

#### Acceptance Criteria

1. WHEN an API request fails due to a network error, THE Frontend_Application SHALL display a toast notification with an error message
2. WHEN the Laravel_API returns a validation error, THE Frontend_Application SHALL display field-specific error messages next to the relevant form inputs
3. WHEN a form submission is successful, THE Frontend_Application SHALL display a success toast notification
4. WHEN the Laravel_API returns a 401 Unauthorized response, THE Frontend_Application SHALL redirect the User to the login page
5. WHEN the Laravel_API returns a 500 Internal Server Error response, THE Frontend_Application SHALL display a generic error message
6. WHEN a User performs an action, THE Frontend_Application SHALL provide visual feedback within 100 milliseconds
7. WHEN a long-running operation is in progress, THE Frontend_Application SHALL display a loading indicator

### Requirement 14: Page Navigation

**User Story:** As a User, I want to navigate between different sections of the application, so that I can access all available features.

#### Acceptance Criteria

1. THE Frontend_Application SHALL provide a navigation menu with links to Dashboard, Traders, Portfolio, and Markets pages
2. WHEN a User clicks a navigation link, THE Frontend_Application SHALL navigate to the corresponding page
3. WHEN a User is on a specific page, THE Frontend_Application SHALL highlight the corresponding navigation menu item
4. WHEN a non-authenticated User attempts to access an authenticated page, THE Frontend_Application SHALL redirect to the login page
5. WHEN an Authenticated_User attempts to access the login or register page, THE Frontend_Application SHALL redirect to the dashboard page
6. THE Frontend_Application SHALL display the application logo in the header on all pages
7. WHEN a User clicks the application logo, THE Frontend_Application SHALL navigate to the home page or dashboard

### Requirement 15: Performance Optimization

**User Story:** As a User, I want pages to load quickly, so that I have a smooth browsing experience.

#### Acceptance Criteria

1. WHEN requesting frequently accessed data, THE Frontend_Application SHALL cache responses in the Session_Manager for up to 60 seconds
2. WHEN rendering pages, THE Frontend_Application SHALL minimize the number of API requests by batching data requests where possible
3. THE Frontend_Application SHALL load CSS files before rendering page content
4. THE Frontend_Application SHALL defer loading of non-critical JavaScript files
5. WHEN including images, THE Frontend_Application SHALL specify width and height attributes to prevent layout shift
6. THE Frontend_Application SHALL compress CSS and JavaScript files for production deployment
7. WHEN the Laravel_API returns an error, THE Frontend_Application SHALL not retry the request more than 3 times

### Requirement 16: Form Validation

**User Story:** As a User, I want immediate feedback when I fill out forms, so that I can correct errors before submitting.

#### Acceptance Criteria

1. WHEN a User submits a form with empty required fields, THE Frontend_Application SHALL display an error message indicating which fields are required
2. WHEN a User enters an invalid email format in an email field, THE Frontend_Application SHALL display an email format validation error
3. WHEN a User enters a password shorter than 8 characters in the registration form, THE Frontend_Application SHALL display a password length validation error
4. WHEN a User enters a non-numeric value in a numeric field, THE Frontend_Application SHALL display a numeric validation error
5. WHEN a User corrects a validation error, THE Frontend_Application SHALL remove the error message immediately
6. THE Frontend_Application SHALL perform client-side validation before submitting forms to the Laravel_API
7. THE Frontend_Application SHALL display server-side validation errors returned by the Laravel_API

### Requirement 17: Accessibility

**User Story:** As a User with accessibility needs, I want the application to be usable with assistive technologies, so that I can access all features.

#### Acceptance Criteria

1. THE Frontend_Application SHALL provide alt text for all informational images
2. THE Frontend_Application SHALL ensure all interactive elements are keyboard accessible
3. WHEN a User navigates using the Tab key, THE Frontend_Application SHALL provide visible focus indicators
4. THE Frontend_Application SHALL use semantic HTML elements (header, nav, main, footer, article, section)
5. THE Frontend_Application SHALL provide ARIA labels for interactive elements that do not have visible text labels
6. THE Frontend_Application SHALL ensure color contrast ratios meet WCAG AA standards with a minimum ratio of 4.5:1 for normal text
7. WHEN displaying error messages, THE Frontend_Application SHALL associate error messages with form inputs using aria-describedby

### Requirement 18: Browser Compatibility

**User Story:** As a User, I want the application to work in modern browsers, so that I can use my preferred browser.

#### Acceptance Criteria

1. THE Frontend_Application SHALL function correctly in Chrome version 90 and later
2. THE Frontend_Application SHALL function correctly in Firefox version 88 and later
3. THE Frontend_Application SHALL function correctly in Safari version 14 and later
4. THE Frontend_Application SHALL function correctly in Edge version 90 and later
5. THE Frontend_Application SHALL use feature detection to gracefully degrade functionality in older browsers
6. THE Frontend_Application SHALL not use JavaScript features that are not supported in ES6 without transpilation

### Requirement 19: Configuration Management

**User Story:** As a System Administrator, I want to configure the application through environment variables, so that I can deploy to different environments without code changes.

#### Acceptance Criteria

1. THE Frontend_Application SHALL read the Laravel_API base URL from an environment variable or configuration file
2. THE Frontend_Application SHALL read the session lifetime from an environment variable or configuration file
3. THE Frontend_Application SHALL read the application debug mode setting from an environment variable or configuration file
4. THE Frontend_Application SHALL read SSL verification settings from an environment variable or configuration file
5. WHERE the debug mode is enabled, THE Frontend_Application SHALL display detailed error messages
6. WHERE the debug mode is disabled, THE Frontend_Application SHALL display generic error messages without exposing sensitive information
7. THE Frontend_Application SHALL use secure default values when environment variables are not set

### Requirement 20: Logging and Debugging

**User Story:** As a Developer, I want to log errors and debug information, so that I can diagnose issues in production.

#### Acceptance Criteria

1. WHEN an API request fails, THE Frontend_Application SHALL log the error details including endpoint, status code, and error message
2. WHEN a PHP error occurs, THE Frontend_Application SHALL log the error with timestamp, file, line number, and stack trace
3. WHERE debug mode is enabled, THE Frontend_Application SHALL display error details in the browser
4. WHERE debug mode is disabled, THE Frontend_Application SHALL not display sensitive error details in the browser
5. THE Frontend_Application SHALL log authentication failures including attempted email and timestamp
6. THE Frontend_Application SHALL write logs to a file in a logs directory outside the public web root
7. WHEN a log file exceeds 10 megabytes, THE Frontend_Application SHALL rotate the log file
