# Implementation Plan: ApexTrade Laravel PHP Backend

## Overview

ApexTrade is a crypto copy trading platform backend built with Laravel 10.x. This implementation plan breaks down the backend into logical phases: project setup, database schema, models, authentication with Sanctum, API controllers and routes, service layer, real-time updates with WebSocket/Pusher, caching, API resources and validation, error handling, and comprehensive testing.

## Tasks

- [x] 1. Set up Laravel project and configure core infrastructure
  - [x] 1.1 Create Laravel 10.x project with required dependencies
    - Install Laravel 10.x with Composer
    - Install Laravel Sanctum for API authentication
    - Install Redis and predis/predis for caching
    - Install Laravel WebSockets or configure Pusher for real-time updates
    - _Requirements: 2.6, 12.1, 14.1, 15.1, 15.2_
  
  - [x] 1.2 Configure environment and database settings
    - Set up `.env` file with database credentials (MySQL/PostgreSQL)
    - Configure Redis connection for caching and broadcasting
    - Configure mail settings for email verification
    - _Requirements: 9.3, 14.1, 15.1, 15.2_
  
  - [x] 1.3 Set up Laravel directory structure
    - Create service layer directory (`app/Services/`)
    - Create request validation classes directory (`app/Http/Requests/`)
    - Create API resources directory (`app/Http/Resources/`)
    - Create events directory (`app/Events/`)
    - _Requirements: All layer separation requirements_
  
  - [x] 1.4 Configure CORS and security settings
    - Update `config/cors.php` with frontend domain
    - Enable rate limiting (100 requests/minute)
    - Configure HTTPS enforcement in production
    - _Requirements: 14.6, 14.7, 15.4, 15.5_

- [x] 2. Create database migrations
  - [x] 2.1 Create users table migration
    - Fields: email, password, username, avatar, bio, email_verified_at, remember_token
    - Add unique index on email and username
    - _Requirements: 2.1, 2.2, 2.3, 9.1, 9.4_
  
  - [x] 2.2 Create traders table migration
    - Fields: username, avatar, bio, total_roi, roi_30d, pnl, win_rate, aum, copiers_count, sharpe_ratio, max_drawdown, avg_trade_duration, total_trades, risk_level, copy_fee, profit_share
    - Add index on risk_level for filtering
    - _Requirements: 3.1, 3.2, 3.3, 6.1, 6.2, 6.3, 6.4, 6.5, 6.6, 7.6, 15.6_
  
  - [x] 2.3 Create market_pairs table migration
    - Fields: symbol, name, price, change_24h, volume_24h, market_cap, sparkline_data (JSON)
    - Add unique index on symbol
    - _Requirements: 1.1, 1.4, 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7_
  
  - [x] 2.4 Create portfolios table migration
    - Fields: user_id (foreign key), total_value, daily_pnl, unrealized_pnl, total_profit, total_fees_paid
    - Add foreign key constraint with cascade delete
    - Add index on user_id
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 15.6_
  
  - [x] 2.5 Create copies table migration
    - Fields: portfolio_id (foreign key), trader_id (foreign key), allocation, current_value, total_roi, daily_pnl, stop_loss_percent, auto_protection_enabled, copy_start_date
    - Add unique constraint on portfolio_id + trader_id
    - Add indexes on portfolio_id and trader_id
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 15.6_
  
  - [x] 2.6 Create trade_history table migration
    - Fields: trader_id (foreign key), pair, side, entry_price, exit_price, size, pnl, pnl_percentage, fees, entry_time, exit_time
    - Add foreign key constraint with cascade delete
    - Add indexes on trader_id and entry_time
    - _Requirements: 7.4, 9.1, 15.6_
  
  - [x] 2.7 Create open_positions table migration
    - Fields: trader_id (foreign key), pair, side, entry_price, current_price, size, pnl, pnl_percentage, entry_time
    - Add foreign key constraint with cascade delete
    - Add index on trader_id
    - _Requirements: 7.3, 9.1_
  
  - [x] 2.8 Create performance_history table migration
    - Fields: trader_id (foreign key), timestamp, value, daily_return
    - Add foreign key constraint with cascade delete
    - Add indexes on trader_id and timestamp
    - _Requirements: 7.1, 13.1, 13.2, 13.3, 13.4, 13.5, 13.6, 13.7_
- [x] 3. Create Eloquent models and relationships
  - [x] 3.1 Create User model with portfolio and copy relationships
    - Define hasOne portfolio relationship
    - DefinehasManyThrough copies relationship
    - Add cast for email_verified_at timestamp
    - _Requirements: 2.1, 2.2, 2.3, 5.1, 5.2, 5.3, 15.6_
  
  - [x] 3.2 Create Trader model with all relationships
    - Define fillable attributes with proper decimal casts
    - Define hasMany tradeHistory, openPositions, performanceHistory, copies relationships
    - Add custom risk_level accessor using max_drawdown thresholds
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 6.1, 6.2, 6.3, 6.4, 6.5, 6.6, 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 15.6_
  
  - [x] 3.3 Create MarketPair model with JSON casting
    - Define fillable attributes with decimal and JSON casts
    - _Requirements: 1.1, 1.4, 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7_
  
  - [x] 3.4 Create Portfolio model with relationships
    - Define fillable attributes with decimal casts
    - Define belongsTo user relationship
    - Define hasMany copies relationship
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 15.6_
  
  - [x] 3.5 Create Copy model with relationships
    - Define fillable attributes with decimal and timestamp casts
    - Define belongsTo portfolio and trader relationships
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 15.6_
  
  - [x] 3.6 Create TradeHistory model
    - Define fillable attributes with decimal casts
    - Define belongsTo trader relationship
    - _Requirements: 7.4, 15.6_
  
  - [x] 3.7 Create OpenPosition model
    - Define fillable attributes with decimal casts
    - Define belongsTo trader relationship
    - _Requirements: 7.3, 15.6_
  
  - [x] 3.8 Create PerformanceHistory model
    - Define fillable attributes with timestamp and decimal casts
    - Define belongsTo trader relationship
    - _Requirements: 7.1, 13.1, 13.2, 13.3, 13.4, 13.5, 13.6, 13.7, 15.6_

- [x] 4. Create API routes and middleware
  - [x] 4.1 Configure API routes (routes/api.php)
    - Define v1 prefix for all API routes
    - Setup public routes: traders, traders/{id}, traders/search, markets, markets/{pairId}
    - Setup auth routes: /auth/register, /auth/login
    - Setup protected routes with auth:sanctum middleware
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7_
  
  - [x] 4.2 Setup WebSocket channels (routes/channels.php)
    - Define prices.{pairId} channel for market data
    - Define portfolio.{userId} channel for portfolio updates
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5, 12.6, 12.7_
  
  - [x] 4.3 Create custom middleware
    - Create EnsureJsonRequest middleware for API input validation
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5, 10.6, 10.7_

- [x] 5. Implement authentication with Laravel Sanctum
  - [x] 5.1 Configure Sanctum for API authentication
    - Publish Sanctum configuration and migrations
    - Update AuthServiceProvider with Sanctum middleware
    - Configure CORS for frontend domain
    - _Requirements: 2.6, 2.7_
  
  - [x] 5.2 Create AuthController with login/register/logout
    - Implement register() with transaction and portfolio creation
    - Implement login() with credential validation and token generation
    - Implement user() to return authenticated user profile
    - Implement logout() to invalidate token
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 11.4, 11.5_
  
  - [x] 5.3 Create authentication validation requests
    - Create LoginRequest with email and password validation
    - Create RegisterRequest with email, password, username validation
    - _Requirements: 2.1, 2.2, 11.1, 11.2, 11.3_
- [x] 6. Create API controllers
  - [x] 6.1 Create TraderController
    - Implement index() with pagination, sorting, filtering, search
    - Implement show() with eager loading relationships
    - Implement performance() with timeframe filtering (7d, 30d, 90d)
    - Implement statistics() with all trader metrics
    - Implement positions() with open positions
    - Implement tradeHistory() with filtering and pagination
    - Implement search() with debounced search
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 14.1, 14.2, 14.3_
  
  - [x] 6.2 Create PortfolioController
    - Implement show() with portfolio and copies eager loading
    - Implement update() with portfolio value changes
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 14.1, 14.2, 14.3_
  
  - [x] 6.3 Create CopyController
    - Implement store() with validation and transaction
    - Implement destroy() to stop copying
    - Implement update() for allocation adjustments
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 11.1, 11.2, 11.3, 14.1, 14.2, 14.3_
  
  - [x] 6.4 Create MarketController
    - Implement index() with pagination, filtering, sorting, search
    - Implement show() with market pair details
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7, 14.1, 14.2, 14.3_

- [x] 7. Create service layer
  - [x] 7.1 Create MarketDataService
    - Implement getMarketPairs() with caching
    - Implement getMarketPairById() with cache
    - Implement refreshMarketPrices() to fetch external data
    - Implement getPriceHistory() for chart data
    - Implement getChartSvgPath() for SVG path calculation
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 13.1, 13.2, 13.3, 13.4, 13.5, 13.6, 13.7, 14.1, 14.2, 14.3_
  
  - [x] 7.2 Create PortfolioService
    - Implement getPortfolio() with user relationship
    - Implement calculateMetrics() for portfolio calculations
    - Implement copyTrader() with validation and transaction
    - Implement stopCopying() with portfolio update
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 15.1, 15.2, 15.3, 15.4, 15.5, 15.6, 15.7_
  
  - [x] 7.3 Create CacheService
    - Implement remember() with TTL
    - Implement put(), get(), forget(), flush()
    - _Requirements: 9.6, 14.1, 14.2, 14.3_
  
  - [x] 7.4 Create WebSocketService
    - Implement broadcastPortfolioUpdate()
    - Implement broadcastPriceUpdate()
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5, 12.6, 12.7_
  
  - [x] 7.5 Create ValidationService
    - Implement validateAllocation()
    - Implement validateStopLoss()
    - _Requirements: 4.2, 4.3, 11.1, 11.2, 11.3_

- [x] 8. Create API resources and validation requests
  - [x] 8.1 Create API Resource classes
    - Create TraderResource with formatted statistics
    - Create PortfolioResource with calculated metrics
    - Create MarketPairResource with sparkline data
    - Create CopyResource with trader relationship
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5, 10.6, 10.7_
  
  - [x] 8.2 Create Request validation classes
    - Create LoginRequest, RegisterRequest
    - Create CreateCopyRequest with allocation/stop loss validation
    - Create SearchTradersRequest
    - Create TradersRequest with sorting/filtering validation
    - Create UpdatePortfolioRequest
    - _Requirements: 2.1, 2.2, 4.1, 4.2, 4.3, 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 8.1, 8.2, 8.3, 8.4, 8.5, 11.1, 11.2, 11.3_

- [x] 9. Implement real-time updates
  - [x] 9.1 Create events for broadcasting
    - Create MarketPriceUpdated event with ShouldBroadcast
    - Create PortfolioUpdated event
    - Implement broadcastWith() for data format
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5, 12.6, 12.7_
  
  - [x] 9.2 Configure broadcasting
    - Update broadcasting.php with Pusher configuration
    - Set up Redis connection for broadcasting
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5, 12.6, 12.7_
  
  - [x] 9.3 Create WebSocket service integration
    - Create WebSocket service class
    - Implement channel subscription logic
    - Implement connection heartbeat
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5, 12.6, 12.7_

- [x] 10. Implement caching strategy
  - [x] 10.1 Configure Redis caching
    - Update cache.php with Redis driver
    - Update database.php with Redis connection
    - _Requirements: 9.6, 14.1, 14.2, 14.3_
  
  - [x] 10.2 Implement caching for market data
    - Cache market_pairs_all for 1 minute
    - Cache individual market pairs for 30 seconds
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7_
  
  - [x] 10.3 Implement caching for trader data
    - Cache traders_list for 5 minutes
    - Cache individual traders for 5 minutes
    - Cache performance data for 1 minute
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 7.1, 7.2, 7.3, 7.4, 7.5, 7.6_
  
  - [x] 10.4 Implement caching for portfolio data
    - Cache portfolios for 30 seconds (short TTL for real-time)
    - Cache portfolio copies for 30 seconds
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6_
  
  - [x] 10.5 Implement cache invalidation
    - Forget cache on portfolio updates
    - Forget cache on price updates
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7_

- [x] 11. Implement error handling and exception classes
  - [x] 11.1 Create custom exception classes
    - Create InsufficientFundsException
    - Create InvalidAllocationException
    - Create AlreadyCopyingException
    - Create ResourceNotFoundException
    - _Requirements: 11.1, 11.2, 11.3, 11.4, 11.5, 11.6_
  
  - [x] 11.2 Configure exception handler
    - Update Handler.php to handle custom exceptions
    - Return proper JSON responses for API errors
    - Return 422 for validation errors
    - Return 404 for resource not found
    - _Requirements: 11.1, 11.2, 11.3, 11.4, 11.5, 11.6_
  
  - [x] 11.3 Implement validation error responses
    - Return field-specific error messages
    - Include error codes in response
    - _Requirements: 11.1, 11.2, 11.3, 11.4, 11.5, 11.6_
- [x] 12. Write comprehensive tests
  - [x] 12.1 Write property test for Portfolio value conservation
    - **Property 1: Portfolio value conservation**
    - *For any* portfolio operation (copying, stopping, allocation update), the sum of the user's portfolio value and total allocation across all copied traders remains constant before and after the operation
    - **Validates: Requirements 4.4, 5.5, 5.6**
  
  - [x] 12.2 Write property test for Allocation validation correctness
    - **Property 2: Allocation validation correctness**
    - *For any* copy trader request, if allocation is below $10 or above available portfolio value, system shall reject with 422 error and portfolio state remains unchanged
    - **Validates: Requirements 4.2, 4.3, 11.1, 11.2**
  
  - [x] 12.3 Write property test for Stop loss range validation
    - **Property 3: Stop loss range validation**
    - *For any* copy trader request, if stop loss is below 1% or above 50%, system shall reject with 422 error and no copy relationship shall be created
    - **Validates: Requirements 4.3, 11.3**
  
  - [x] 12.4 Write property test for Profit share calculation
    - **Property 4: Profit share calculation**
    - *For any* copied trader, profit share fee (10%) shall be calculated as 10% of positive unrealized PnL, consistently applied across all portfolio recalculations
    - **Validates: Requirements 4.6, 5.4**
  
  - [x] 12.5 Write property test for Risk level classification consistency
    - **Property 5: Risk level classification consistency**
    - *For any* trader record, risk level (Low/Medium/High) shall be consistently calculated from max_drawdown using thresholds: <10% = Low, 10-25% = Medium, >25% = High
    - **Validates: Requirements 6.1, 6.2, 6.3, 6.4, 6.5**
  
  - [x] 12.6 Write property test for Market data freshness
    - **Property 6: Market data freshness**
    - *For any* market pair endpoint, 24-hour change percentage shall be calculated from a price point approximately 24 hours in the past
    - **Validates: Requirements 1.4, 8.7**
  
  - [x] 12.7 Write property test for Pagination completeness
    - **Property 7: Pagination completeness**
    - *For any* paginated trader or market pair list, when total items is N and page size is M, system shall return exactly ceil(N/M) total pages
    - **Validates: Requirements 3.1, 8.1**
  
  - [x] 12.8 Write property test for Atomic portfolio operations
    - **Property 8: Atomic portfolio operations**
    - *For any* portfolio operation modifying multiple database records, either ALL changes shall be persisted successfully or NONE shall be persisted
    - **Validates: Requirements 15.1, 15.2, 15.6**
  
  - [x] 12.9 Write property test for Authentication token invalidity
    - **Property 9: Authentication token invalidity**
    - *For any* authenticated endpoint, once token is invalidated (logout or expiration), subsequent requests using that token shall be rejected with 401 Unauthorized
    - **Validates: Requirements 2.4, 2.7**
  
  - [x] 12.10 Write property test for Search query independence
    - **Property 10: Search query independence**
    - *For any* search query that returns results, increasing page number while keeping page size constant shall return non-overlapping subsets of total results
    - **Validates: Requirements 3.6, 8.5**

- [x] 13. Write integration tests
  - [x] 13.1 Write unit tests for MarketDataService
    - Test getMarketPairs() with caching
    - Test refreshMarketPrices() with external API calls
    - Test getPriceHistory() with different timeframes
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 13.1, 13.2, 13.3, 13.4, 13.5, 13.6, 13.7_
  
  - [x] 13.2 Write unit tests for PortfolioService
    - Test calculateMetrics() with various portfolio states
    - Test copyTrader() with validation scenarios
    - Test stopCopying() with portfolio update
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 15.1, 15.2, 15.3, 15.4, 15.5, 15.6, 15.7_
  
  - [x] 13.3 Write unit tests for validation services
    - Test Allocation validation
    - Test Stop loss validation
    - _Requirements: 4.2, 4.3, 11.1, 11.2, 11.3_
  
  - [x] 13.4 Write feature tests for AuthController
    - Test register() with valid data
    - Test login() with valid/invalid credentials
    - Test logout() with valid token
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5_
  
  - [x] 13.5 Write feature tests for TraderController
    - Test index() with pagination and sorting
    - Test show() with relationships
    - Test search() with query parameter
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 7.1, 7.2, 7.3, 7.4, 7.5, 7.6_
  
  - [x] 13.6 Write feature tests for PortfolioController
    - Test show() with portfolio data
    - Test update() with portfolio value changes
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6_
  
  - [x] 13.7 Write feature tests for CopyController
    - Test store() with valid allocation
    - Test store() with invalid allocation
    - Test destroy() to stop copying
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7_
  
  - [x] 13.8 Write feature tests for MarketController
    - Test index() with filtering and pagination
    - Test show() with market pair details
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7_
  
  - [x] 13.9 Write integration tests for database operations
    - Test trader creation with risk level calculation
    - Test portfolio copying with transaction
    - Test portfolio value recalculation
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 15.1, 15.2, 15.3, 15.4, 15.5, 15.6, 15.7_

- [x] 14. Setup test infrastructure
  - [x] 14.1 Configure PHPUnit for Laravel
    - Set up database migrations for testing
    - Configure PHPUnit.xml with test database
    - _Requirements: All testing requirements_
  
  - [x] 14.2 Create test factories
    - Create UserFactory
    - Create TraderFactory
    - Create MarketPairFactory
    - Create PortfolioFactory
    - Create CopyFactory
    - _Requirements: All testing requirements_
  
  - [x] 14.3 Create test utilities
    - Create test helpers for authentication
    - Create test helpers for API calls
    - _Requirements: All testing requirements_

- [x] 15. Setup deployment and documentation
  - [x] 15.1 Create deployment configuration
    - Create deployment scripts for production
    - Set up environment variables template
    - _Requirements: Implementation setup_
  
  - [x] 15.2 Create API documentation
    - Document all API endpoints with OpenAPI/Swagger
    - Include request/response examples
    - Include authentication requirements
    - _Requirements: 15.3, 15.4, 15.5_
  
  - [x] 15.3 Create README.md
    - Project description
    - Setup instructions
    - API usage examples
    - Deployment guide
    - _Requirements: Implementation setup_

- [x] 16. Checkpoint - Ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- Each task references specific requirements for traceability
- Property tests validate universal correctness properties across all inputs
- Unit tests validate specific examples and edge cases
- Integration tests validate end-to-end flows
- Checkpoints ensure incremental validation
- Tasks marked with `*` are optional and can be skipped for faster MVP

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2", "1.3", "1.4"] },
    { "id": 1, "tasks": ["2.1", "2.2", "2.3", "2.4"] },
    { "id": 2, "tasks": ["2.5", "2.6", "2.7", "2.8"] },
    { "id": 3, "tasks": ["3.1", "3.2", "3.3", "3.4", "3.5", "3.6", "3.7", "3.8"] },
    { "id": 4, "tasks": ["4.1", "4.2", "4.3", "5.1", "5.2", "5.3"] },
    { "id": 5, "tasks": ["6.1", "6.2", "6.3", "6.4", "7.1", "7.2", "7.3"] },
    { "id": 6, "tasks": ["7.4", "7.5", "8.1", "8.2", "9.1", "9.2", "9.3"] },
    { "id": 7, "tasks": ["10.1", "10.2", "10.3", "10.4", "10.5", "11.1", "11.2", "11.3"] },
    { "id": 8, "tasks": ["12.1", "12.2", "12.3", "12.4", "12.5", "12.6", "12.7", "12.8", "12.9", "12.10"] },
    { "id": 9, "tasks": ["13.1", "13.2", "13.3", "13.4", "13.5", "13.6", "13.7", "13.8", "13.9"] },
    { "id": 10, "tasks": ["14.1", "14.2", "14.3", "15.1", "15.2", "15.3"] },
    { "id": 11, "tasks": ["16"] }
  ]
}
```