# Requirements Document: ApexTrade Laravel PHP Backend

## Introduction

ApexTrade is a crypto copy trading platform that enables users to discover, analyze, and automatically copy professional traders' strategies. This document captures the backend requirements for the Laravel PHP implementation, focusing on API architecture, authentication, data persistence, real-time updates via WebSocket/Pusher, and service integrations. The backend supports the existing React frontend and provides all necessary data endpoints for the trading platform functionality.

## Glossary

- **ApexTrade**: The Laravel backend API system
- **API**: Application Programming Interface exposing trading platform data and operations
- **Trader**: A professional trader whose strategies can be copied by users
- **User**: A registered user of the ApexTrade platform
- **Portfolio**: A user's collection of copied traders and associated allocations
- **Allocation**: The amount of USDT a user commits to copying a specific trader
- **Stop Loss**: A risk management parameter that stops copying when losses exceed a threshold percentage
- **Profit Share**: A fixed 10% fee charged on profits from copied traders
- **WebSocket**: Real-time communication protocol for price updates
- **Pusher**: Third-party service for real-time messaging (alternative to WebSocket)
- **Market Pair**: A cryptocurrency trading pair (e.g., BTC/USDT, ETH/USDT)
- **Performance History**: Historical portfolio value data for a trader
- **Risk Level**: A classification (Low, Medium, High) indicating trader volatility

## Requirements

### Requirement 1: Real-Time Market Data Provision

**User Story:** As a frontend application, I want to receive real-time cryptocurrency price updates from the backend, so that users can view current market prices without manual refresh.

#### Acceptance Criteria

1. WHEN market data is requested, THEN THE ApexTrade API SHALL return current prices for all cryptocurrency pairs
2. THE ApexTrade SHALL expose a WebSocket endpoint at `/ws/prices` for real-time price updates
3. WHERE WebSocket is unavailable, THEN THE ApexTrade SHALL provide Pusher channel integration as alternative
4. WHEN price updates are published, THEN THE System SHALL include current price, 24-hour change percentage, volume, and market cap
5. FOR ALL cryptocurrency pairs, price updates SHALL be published every 1.8 seconds
6. WHERE price update publishing fails, THEN THE ApexTrade SHALL retain previous values and retry the update
7. WHEN a client subscribes to a market pair, THEN THE System SHALL begin pushing updates for that pair

### Requirement 2: API Authentication System

**User Story:** As a user, I want to authenticate with the API and maintain a secure session, so that my portfolio and personal data are protected.

#### Acceptance Criteria

1. WHEN a POST request is made to `/api/auth/login`, THEN THE ApexTrade SHALL validate credentials and return JWT token
2. WHEN a POST request is made to `/api/auth/register`, THEN THE ApexTrade SHALL create new user account and return JWT token
3. WHEN a GET request is made to `/api/auth/user` with valid JWT, THEN THE System SHALL return authenticated user profile
4. WHERE JWT token is expired or invalid, THEN THE ApexTrade SHALL return 401 Unauthorized status
5. WHEN a POST request is made to `/api/auth/logout` with valid token, THEN THE System SHALL invalidate the token
6. THE ApexTrade SHALL use Laravel Passport or Sanctum for OAuth2 authentication
7. WHERE authentication middleware is applied, THEN THE System SHALL reject requests without valid credentials

### Requirement 3: Trader Discovery and Search

**User Story:** As a frontend application, I want to retrieve trader data and search functionality from the backend, so that users can discover traders to copy.

#### Acceptance Criteria

1. WHEN a GET request is made to `/api/traders`, THEN THE ApexTrade SHALL return paginated list of top traders
2. WHERE query parameter `sort` is provided, THEN THE System SHALL sort results by specified column (roi_30d, pnl, win_rate, copiers_count)
3. WHERE query parameter `direction` is provided, THEN THE System SHALL sort in ascending or descending order
4. WHEN a GET request is made to `/api/traders/{id}`, THEN THE ApexTrade SHALL return detailed trader profile including performance history
5. WHEN a GET request is made to `/api/traders/search?query={text}`, THEN THE System SHALL return traders matching search query
6. WHERE search query is empty or omitted, THEN THE ApexTrade SHALL return all traders (paginated)
7. FOR ALL trader search results, THEN THE ApexTrade SHALL include trader name, avatar, ROI, AUM, win rate, risk level, and copiers count

### Requirement 4: Copy Trader Functionality

**User Story:** As a frontend application, I want to execute copy trader operations through the backend API, so that users can copy professional traders' strategies.

#### Acceptance Criteria

1. WHEN a POST request is made to `/api/copies` with valid allocation and stop loss, THEN THE ApexTrade SHALL create copy relationship
2. WHERE allocation is below $10 or above user's portfolio value, THEN THE System SHALL return 422 Validation Error
3. WHERE stop loss is below 1% or above 50%, THEN THE ApexTrade SHALL return 422 Validation Error
4. WHEN a copy is successfully created, THEN THE System SHALL deduct allocation from user's portfolio and add trader to copied list
5. WHERE copying fails due to database error, THEN THE ApexTrade SHALL return 500 Internal Server Error
6. WHEN a copy relationship exists, THEN THE System SHALL apply 10% profit share on profits
7. WHERE a user confirms copying, THEN THE ApexTrade SHALL return updated portfolio and copy relationship details

### Requirement 5: Portfolio Management

**User Story:** As a frontend application, I want to manage user portfolios through the backend API, so that users can track their copied traders and performance.

#### Acceptance Criteria

1. WHEN a GET request is made to `/api/portfolios/{userId}`, THEN THE ApexTrade SHALL return complete portfolio data
2. WHERE a copy relationship is removed, THEN THE System SHALL recalculate total portfolio value, daily PnL, unrealized PnL, total profit, and fees
3. WHEN portfolio data is requested, THEN THE ApexTrade SHALL include all copied traders with allocations and current values
4. FOR ALL portfolio values, THEN THE ApexTrade SHALL calculate total value, daily PnL, unrealized PnL, total profit, total fees paid
5. WHEN allocation is updated for a copy relationship, THEN THE System SHALL recalculate portfolio metrics and return updated data
6. WHERE a user stops copying a trader, THEN THE ApexTrade SHALL remove the copy relationship and update portfolio
7. WHEN portfolio data changes, THEN THE System SHALL publish updates via WebSocket/Pusher for real-time frontend sync

### Requirement 6: Risk Management

**User Story:** As a frontend application, I want to retrieve risk level classifications from the backend, so that users can understand trader risk profiles.

#### Acceptance Criteria

1. WHERE a trader's max_drawdown is below 10%, THEN THE ApexTrade SHALL classify risk level as "Low"
2. WHERE a trader's max_drawdown is between 10% and 25%, THEN THE System SHALL classify risk level as "Medium"
3. WHERE a trader's max_drawdown exceeds 25%, THEN THE ApexTrade SHALL classify risk level as "High"
4. FOR ALL trader records, THEN THE ApexTrade SHALL include risk_level field in API responses
5. WHEN risk classification is requested, THEN THE System SHALL calculate based on current max_drawdown value
6. WHERE a trader's risk level changes, THEN THE ApexTrade SHALL update the record and notify subscribers

### Requirement 7: Trader Profile Data

**User Story:** As a frontend application, I want to retrieve comprehensive trader profile data from the backend, so that users can evaluate traders thoroughly.

#### Acceptance Criteria

1. WHEN a GET request is made to `/api/traders/{id}/performance`, THEN THE ApexTrade SHALL return performance history data
2. WHERE performance history is requested with timeframe parameter, THEN THE System SHALL return data for specified period (7d, 30d, 90d)
3. WHEN a GET request is made to `/api/traders/{id}/statistics`, THEN THE ApexTrade SHALL return all required statistics (Total ROI, Max Drawdown, Sharpe Ratio, Win Rate, Avg Trade Duration, Total Trades)
4. WHEN a GET request is made to `/api/traders/{id}/positions`, THEN THE System SHALL return open positions with PnL
5. WHEN a GET request is made to `/api/traders/{id}/history`, THEN THE ApexTrade SHALL return trade history with filtering support
6. FOR ALL trader profile endpoints, THEN THE ApexTrade SHALL include risk_level and profit_share fields
7. WHEN trade history filtering is applied, THEN THE System SHALL return filtered results with pagination

### Requirement 8: Markets Data API

**User Story:** As a frontend application, I want to retrieve cryptocurrency market data from the backend, so that users can browse trading pairs.

#### Acceptance Criteria

1. WHEN a GET request is made to `/api/markets`, THEN THE ApexTrade SHALL return all available cryptocurrency pairs
2. WHERE query parameter `filter` is provided, THEN THE System SHALL filter pairs based on 24-hour change (gainers, losers)
3. WHERE query parameter `sort` is provided, THEN THE ApexTrade SHALL sort results by specified column (price, change_24h, volume_24h, market_cap)
4. WHEN a GET request is made to `/api/markets/{pairId}`, THEN THE System SHALL return detailed market pair data
5. WHERE search query is provided, THEN THE ApexTrade SHALL filter pairs by symbol or name matching
6. FOR ALL market pair responses, THEN THE System SHALL include 7-day sparkline data for charts
7. WHEN market data is requested, THEN THE ApexTrade SHALL include all fields: symbol, name, price, change_24h, volume_24h, market_cap

### Requirement 9: Data Persistence and Storage

**User Story:** As a backend system, I want to persist user data and portfolio state to the database, so that users don't lose their settings across sessions.

#### Acceptance Criteria

1. WHEN a user copies a trader, THEN THE ApexTrade SHALL save copy relationship to database
2. WHEN a user's portfolio is updated, THEN THE System SHALL persist changes to portfolio records
3. WHERE user settings are modified, THEN THE ApexTrade SHALL save updated settings to database
4. WHEN authentication tokens are created, THEN THE System SHALL store token records securely
5. FOR ALL financial calculations, THEN THE ApexTrade SHALL use precise decimal arithmetic (18 decimal places)
6. WHEN portfolio data is requested, THEN THE ApexTrade SHALL return cached results for repeated requests
7. WHERE database queries are executed, THEN THE System SHALL use database indexing for performance

### Requirement 10: API Response Formatting

**User Story:** As a frontend developer, I want consistent API response formats, so that I can reliably parse and use the data.

#### Acceptance Criteria

1. WHEN a request succeeds, THEN THE ApexTrade SHALL return JSON response with `data` and `meta` fields
2. WHERE pagination is applied, THEN THE System SHALL include `pagination` object with current_page, per_page, total, last_page
3. WHEN a request fails, THEN THE ApexTrade SHALL return JSON response with `error` field containing message and code
4. WHERE validation fails, THEN THE System SHALL return 422 status with `errors` object listing field-specific messages
5. FOR ALL timestamp fields, THEN THE ApexTrade SHALL use ISO 8601 format
6. WHERE numerical values are returned, THEN THE System SHALL use appropriate precision (2 decimals for percentages, 8 decimals for cryptocurrency prices)
7. WHEN error responses are returned, THEN THE ApexTrade SHALL include traceback only in development environment

### Requirement 11: Error Handling and Validation

**User Story:** As a frontend application, I want clear error messages from the backend, so that users can understand and resolve issues.

#### Acceptance Criteria

1. WHERE allocation amount is below $10, THEN THE ApexTrade SHALL return 422 with error "Allocation must be at least $10"
2. WHERE allocation exceeds portfolio value, THEN THE System SHALL return 422 with error "Insufficient portfolio value"
3. WHERE stop loss is below 1% or above 50%, THEN THE ApexTrade SHALL return 422 with error "Stop loss must be between 1% and 50%"
4. WHERE authentication fails, THEN THE ApexTrade SHALL return 401 with error "Unauthorized"
5. WHERE resource not found, THEN THE System SHALL return 404 with error "Resource not found"
6. WHERE database operation fails, THEN THE ApexTrade SHALL return 500 with generic error message
7. WHEN validation errors occur, THEN THE System SHALL include field names in error response for frontend display

### Requirement 12: WebSocket/Pusher Integration

**User Story:** As a real-time data consumer, I want to receive market updates via WebSocket or Pusher, so that I can maintain live price displays without polling.

#### Acceptance Criteria

1. THE ApexTrade SHALL expose WebSocket endpoint at `/ws/prices` with authentication middleware
2. WHEN a client connects to WebSocket, THEN THE System SHALL subscribe to requested market pairs
3. WHERE Pusher is configured, THEN THE ApexTrade SHALL publish price updates to corresponding channels
4. WHEN price updates are published, THEN THE System SHALL include pair_id, price, change_24h, timestamp
5. FOR ALL real-time updates, THEN THE ApexTrade SHALL maintain connection heartbeat to prevent timeout
6. WHERE connection drops, THEN THE System SHALL attempt reconnection with exponential backoff
7. WHEN a client unsubscribes from a market pair, THEN THE ApexTrade SHALL stop sending updates for that pair

### Requirement 13: Chart Data Generation

**User Story:** As a frontend application, I want to retrieve chart-ready data from the backend, so that I can render performance charts without client-side calculation.

#### Acceptance Criteria

1. WHEN performance chart data is requested, THEN THE ApexTrade SHALL return array of price points with timestamps
2. WHERE timeframe parameter is provided, THEN THE System SHALL return appropriately filtered data points
3. WHEN SVG path data is requested, THEN THE ApexTrade SHALL calculate path coordinates for SVG rendering
4. FOR all chart data responses, THEN THE ApexTrade SHALL include min_value, max_value, and data_points
5. WHEN donut chart data is requested, THEN THE System SHALL calculate arc angles proportional to allocation percentages
6. WHERE chart data is cached, THEN THE ApexTrade SHALL use Redis or Memcached for performance
7. WHEN chart data changes, THEN THE System SHALL invalidate cache and regenerate

### Requirement 14: Performance Optimization

**User Story:** As a high-traffic platform, I want the API to respond quickly and scale efficiently, so that users have a smooth experience.

#### Acceptance Criteria

1. WHEN standard API requests are made, THEN THE ApexTrade SHALL respond within 200ms for 95th percentile
2. WHERE database queries are executed, THEN THE System SHALL use eager loading to prevent N+1 queries
3. WHEN market data is requested, THEN THE ApexTrade SHALL return cached results for repeated requests
4. FOR all API responses, THEN THE System SHALL use JSON serialization optimizations
5. WHERE real-time updates are published, THEN THE ApexTrade SHALL batch messages to reduce overhead
6. WHEN API rate limiting is configured, THEN THE System SHALL return 429 status when limit exceeded
7. FOR all database connections, THEN THE ApexTrade SHALL use persistent connections with connection pooling

### Requirement 15: Data Integrity and Transactions

**User Story:** As a financial platform, I want to ensure data integrity during portfolio operations, so that user funds and allocations are accurate.

#### Acceptance Criteria

1. WHEN a copy trader operation is executed, THEN THE ApexTrade SHALL use database transactions to ensure atomicity
2. WHERE any part of a portfolio operation fails, THEN THE System SHALL rollback all changes
3. FOR ALL financial calculations, THEN THE ApexTrade SHALL use precise decimal arithmetic without rounding errors
4. WHEN portfolio values are updated, THEN THE System SHALL verify consistency before persisting
5. WHERE concurrent updates occur, THEN THE ApexTrade SHALL use optimistic locking to prevent conflicts
6. FOR all trade operations, THEN THE System SHALL maintain audit trail of all changes
7. WHEN portfolio recalculations are performed, THEN THE ApexTrade SHALL validate results against source data

## Non-Functional Requirements

### Performance

1. **API Response Time**: 95% of API requests SHALL complete within 200ms under normal load
2. **WebSocket Latency**: Real-time price updates SHALL be delivered within 100ms of source update
3. **Database Query Performance**: Complex queries SHALL execute within 50ms with proper indexing
4. **Caching Efficiency**: Cached responses SHALL have hit rate greater than 90% for repeated requests
5. **Real-time Scaling**: WebSocket/Pusher integration SHALL support at least 1000 concurrent connections per server instance

### Security

1. **Authentication**: ALL authenticated endpoints SHALL require valid JWT or Passport token
2. **Input Validation**: ALL user inputs SHALL be validated against defined rules and ranges
3. **SQL Injection Prevention**: THE ApexTrade SHALL use Eloquent ORM or parameterized queries exclusively
4. **XSS Prevention**: ALL user-provided content SHALL be sanitized before storage
5. **Rate Limiting**: API SHALL enforce rate limits (100 requests per minute per user)
6. **CORS Configuration**: Cross-origin requests SHALL be restricted to frontend domain
7. **HTTPS Enforcement**: ALL production traffic SHALL use HTTPS encryption

### Reliability

1. **Error Recovery**: Where API endpoints fail, THE System SHALL return appropriate HTTP status codes with descriptive messages
2. **Database Failover**: Connection failures SHALL trigger automatic reconnection with retry logic
3. **Cache Resilience**: Where cache is unavailable, THE ApexTrade SHALL serve fresh data from database
4. **Real-time Availability**: WebSocket/Pusher service SHALL maintain 99.9% uptime
5. **Data Backup**: Portfolio and user data SHALL be backed up daily with point-in-time recovery

### Maintainability

1. **Code Organization**: Backend code SHALL follow Laravel conventions with clear separation of controllers, services, and repositories
2. **API Documentation**: All endpoints SHALL be documented using OpenAPI/Swagger specification
3. **Test Coverage**: Critical business logic SHALL have 80%+ unit test coverage
4. **Logging**: All API requests and errors SHALL be logged with context for debugging
5. **Versioning**: API SHALL be versioned (`/api/v1/*`) for future compatibility

### Compatibility

1. **Laravel Version**: Backend SHALL use Laravel 10.x or later for stability and features
2. **PHP Version**: System SHALL require PHP 8.1 or later for type safety and performance
3. **Database**: MySQL 8.0+ or PostgreSQL 14+ SHALL be supported with Eloquent migrations
4. **Frontend Integration**: API SHALL be compatible with existing React frontend consumption patterns
5. **WebSocket Support**: Implementation SHALL support Laravel WebSockets or Pusher integration
</content>