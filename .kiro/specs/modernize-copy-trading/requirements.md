# Requirements Document

## Introduction

This document outlines the requirements for modernizing the copy trading page (/traders) in the ApexTrade platform. The modernization focuses on three key areas: integrating real trader data from the Bybit Copy Trading API, replacing the current avatar system with realistic human avatars, and enhancing the overall UI/UX with modern design patterns. The goal is to create a professional, trustworthy platform that displays authentic trader performance while maintaining excellent performance and user experience.

## Glossary

- **System**: The ApexTrade copy trading platform frontend and backend
- **Bybit_API**: The Bybit Copy Trading API service that provides real trader data
- **Trader_Service**: The backend service responsible for fetching, caching, and merging trader data
- **Frontend**: The PHP-based user interface displaying trader information
- **Cache_Manager**: The component responsible for storing and managing cached API responses
- **Avatar_Service**: The component responsible for generating and serving realistic human avatars
- **Trader_Data**: Information about a trader including performance metrics, profile, and trading history
- **Sample_Traders**: The fallback dataset of traders used when the Bybit API is unavailable
- **Copy_Modal**: The user interface modal for initiating a copy trade
- **Filter_Component**: The UI element allowing users to filter and search traders
- **API_Response**: Data returned from the Bybit Copy Trading API
- **Performance_Metrics**: Quantitative measures of trader success including ROI, win rate, PnL, AUM
- **Rate_Limit**: The maximum number of API requests allowed within a time window
- **Fallback_Data**: Sample trader data used when API calls fail or are unavailable

## Requirements

### Requirement 1: Bybit API Integration

**User Story:** As a user, I want to see real trader data from Bybit, so that I can make informed decisions based on actual performance.

#### Acceptance Criteria

1. WHEN the traders page loads, THE Trader_Service SHALL fetch real trader data from the Bybit_API
2. THE Trader_Service SHALL merge Bybit_API trader data with Sample_Traders data to create a comprehensive dataset
3. IF the Bybit_API request fails, THEN THE Trader_Service SHALL return Sample_Traders as Fallback_Data without displaying errors to the user
4. THE Trader_Service SHALL parse Bybit_API Performance_Metrics including ROI (7d, 30d, 90d, 1y), win rate, total trades, AUM, and copiers count
5. WHEN displaying trader information, THE Frontend SHALL render all available Performance_Metrics in a consistent format regardless of data source

### Requirement 2: API Rate Limiting and Error Handling

**User Story:** As a system administrator, I want the system to handle API rate limits gracefully, so that the platform remains responsive even when API quotas are exceeded.

#### Acceptance Criteria

1. WHEN the Bybit_API returns a rate limit error, THE Trader_Service SHALL use cached data if available
2. IF no cached data exists and rate limit is exceeded, THEN THE Trader_Service SHALL return Sample_Traders as Fallback_Data
3. THE Trader_Service SHALL log all API errors with timestamps and error details for monitoring
4. WHEN the Bybit_API response time exceeds 5 seconds, THE Trader_Service SHALL timeout and use Fallback_Data
5. THE System SHALL display a subtle notification when Fallback_Data is used instead of live API data

### Requirement 3: Response Caching

**User Story:** As a user, I want the page to load quickly, so that I can browse traders without delays.

#### Acceptance Criteria

1. WHEN the Trader_Service successfully fetches data from Bybit_API, THE Cache_Manager SHALL store the API_Response
2. THE Cache_Manager SHALL store cached responses for 5 minutes before considering them stale
3. WHEN cached data is available and not stale, THE Trader_Service SHALL return cached data without calling Bybit_API
4. THE Cache_Manager SHALL invalidate cache entries older than 5 minutes
5. WHERE cache invalidation occurs, THE Trader_Service SHALL fetch fresh data from Bybit_API on the next request

### Requirement 4: Realistic Human Avatars

**User Story:** As a user, I want to see professional, human-like avatars for traders, so that the platform feels trustworthy and relatable.

#### Acceptance Criteria

1. THE Avatar_Service SHALL replace the current pravatar.cc system with a more realistic avatar generation system
2. THE Avatar_Service SHALL provide avatars representing diverse ethnicities, ages, and genders
3. THE System SHALL ensure all generated avatars appear professional and human (not AI-generated or robotic in appearance)
4. WHEN a trader profile lacks a custom avatar, THE Avatar_Service SHALL generate a deterministic avatar based on the trader's identifier
5. THE Avatar_Service SHALL cache generated avatars to ensure consistency across page loads

### Requirement 5: Modern UI Card Layouts

**User Story:** As a user, I want to see an attractive, modern interface, so that the platform feels contemporary and professional.

#### Acceptance Criteria

1. THE Frontend SHALL render trader cards with enhanced visual styling including improved spacing, shadows, and border radius
2. WHEN a user hovers over a trader card, THE Frontend SHALL apply smooth transform and shadow transitions
3. THE Frontend SHALL use a modern color palette with CSS variables for consistent theming
4. THE Frontend SHALL display trader cards in a responsive grid layout that adapts to screen size
5. THE Frontend SHALL use modern typography with appropriate font weights and hierarchy

### Requirement 6: Smooth Animations and Transitions

**User Story:** As a user, I want smooth, polished interactions, so that the platform feels responsive and high-quality.

#### Acceptance Criteria

1. WHEN a user hovers over interactive elements, THE Frontend SHALL apply CSS transitions with durations between 200ms and 300ms
2. WHEN the Copy_Modal opens, THE Frontend SHALL animate the modal entrance with a fade-in and slide-up effect
3. THE Frontend SHALL apply transform transitions to trader cards on hover with GPU-accelerated properties
4. WHEN filters are applied, THE Frontend SHALL animate the transition of filtered results
5. THE Frontend SHALL use easing functions (ease-in-out or cubic-bezier) for all animations to create natural motion

### Requirement 7: Enhanced Stats Display

**User Story:** As a user, I want to quickly understand a trader's performance, so that I can identify promising traders efficiently.

#### Acceptance Criteria

1. THE Frontend SHALL display comprehensive Performance_Metrics including ROI for multiple timeframes (7d, 30d, 90d, 1y)
2. THE Frontend SHALL use visual hierarchy with larger font sizes for primary metrics (30d ROI) and smaller sizes for secondary metrics
3. THE Frontend SHALL apply color coding to performance values with green for positive returns and red for negative returns
4. THE Frontend SHALL display risk level indicators with color-coded badges (green for low, yellow for medium, red for high)
5. THE Frontend SHALL show trader verification status with distinct visual badges
6. THE Frontend SHALL display social proof elements including copiers count and success rate prominently

### Requirement 8: Mobile Responsiveness

**User Story:** As a mobile user, I want the copy trading page to work well on my device, so that I can research traders on the go.

#### Acceptance Criteria

1. WHEN the viewport width is less than 900px, THE Frontend SHALL adjust the grid layout to display fewer columns
2. WHEN the viewport width is less than 600px, THE Frontend SHALL display trader cards in a single-column layout
3. THE Frontend SHALL ensure all interactive elements have touch-friendly sizes (minimum 44x44px)
4. THE Frontend SHALL make the Copy_Modal responsive with appropriate width and padding on mobile devices
5. THE Frontend SHALL stack filter controls vertically on small screens for better usability

### Requirement 9: Enhanced Filtering and Search

**User Story:** As a user, I want to filter and search traders efficiently, so that I can find traders matching my criteria quickly.

#### Acceptance Criteria

1. WHEN a user types in the search input, THE Filter_Component SHALL debounce the input with a 300ms delay before triggering search
2. THE Filter_Component SHALL provide visual feedback for active filters with distinct styling
3. WHEN filters are applied, THE Frontend SHALL update the URL query parameters to maintain filter state on page refresh
4. THE Frontend SHALL display a count of filtered results and active filter chips
5. WHEN a user clears all filters, THE Frontend SHALL reset to the default view showing all traders

### Requirement 10: Modern Copy Trading Modal

**User Story:** As a user, I want a clear, informative modal when copying a trader, so that I understand what I'm committing to before proceeding.

#### Acceptance Criteria

1. WHEN a user clicks the copy button, THE Copy_Modal SHALL display with the trader's name and key Performance_Metrics
2. THE Copy_Modal SHALL include an investment amount input field with a minimum value of $100
3. WHEN the user changes the investment amount, THE Copy_Modal SHALL calculate and display projected ROI based on the trader's 30d performance
4. THE Copy_Modal SHALL validate the investment amount and display error messages for invalid inputs (less than minimum, non-numeric)
5. THE Copy_Modal SHALL include a copy mode selector allowing users to choose between smart copy (auto-adjust) and fixed amount modes
6. WHEN the user confirms the copy action, THE System SHALL send a POST request to the portfolio copy endpoint with the investment details

### Requirement 11: Backend API Endpoints

**User Story:** As a frontend developer, I want well-defined API endpoints, so that I can integrate trader data and copy functionality seamlessly.

#### Acceptance Criteria

1. THE System SHALL provide a GET endpoint at /api/v1/traders that returns merged Bybit and sample trader data
2. THE System SHALL provide a GET endpoint at /api/v1/traders/{id} that returns detailed information for a specific trader
3. THE System SHALL provide a POST endpoint at /api/v1/portfolio/copy that accepts trader ID, investment amount, and copy mode
4. WHEN the /api/v1/traders endpoint is called, THE Trader_Service SHALL accept query parameters for search, sort, risk filter, and pagination
5. THE System SHALL return API responses in JSON format with consistent structure including data, metadata, and error fields

### Requirement 12: Trading History Visualization

**User Story:** As a user, I want to see a trader's historical performance, so that I can assess their consistency over time.

#### Acceptance Criteria

1. THE Frontend SHALL display a sparkline chart showing the trader's performance over the last 6 months
2. THE Frontend SHALL use color coding in the sparkline with green for positive trends and red for negative trends
3. WHEN a user hovers over the sparkline, THE Frontend SHALL display a tooltip with specific return values for each data point
4. THE System SHALL fetch historical performance data from Bybit_API when available
5. WHERE historical data is unavailable, THE System SHALL generate representative historical data based on current Performance_Metrics
