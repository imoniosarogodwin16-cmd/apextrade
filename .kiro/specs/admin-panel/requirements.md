# Requirements Document

# ApexTrade Admin Panel - Requirements

## Introduction

The ApexTrade Admin Panel is a comprehensive web-based administration interface for managing the ApexTrade cryptocurrency copy trading platform. It provides administrators with critical tools to manage users, financial transactions, copy trading operations, investment plans, and platform security. Built with pure PHP, HTML, CSS, and minimal JavaScript for reliability and simplicity.

This is a production cryptocurrency trading platform where security, audit trails, and fraud prevention are essential requirements.

## Glossary

- **Admin_Panel**: The web-based administrative interface for platform management
- **System**: The ApexTrade backend API and database
- **Admin_User**: An authenticated administrator with management privileges
- **Platform_User**: A registered user of the ApexTrade trading platform
- **KYC_Submission**: Know Your Customer verification document submission
- **Financial_Transaction**: Any deposit or withdrawal operation
- **Copy_Trading_Position**: An active relationship where one user copies another's trades
- **Investment_Package**: A predefined investment plan with fixed ROI and duration
- **Audit_Log**: Immutable record of all administrative actions
- **Suspicious_Activity_Flag**: Automated alert for potentially fraudulent behavior

## Requirements

### Requirement 1: Admin Authentication

**User Story:** As an administrator, I want to securely log in to the admin panel, so that I can manage the platform with proper access control.

#### Acceptance Criteria

1. THE Admin_Panel SHALL provide email and password login fields
2. WHEN an Admin_User submits valid credentials, THE System SHALL authenticate via API endpoint /api/v1/auth/login
3. WHEN authentication succeeds, THE Admin_Panel SHALL create a session and redirect to dashboard
4. WHEN authentication fails, THE Admin_Panel SHALL display an error message
5. THE Admin_Panel SHALL persist the session across page requests
6. WHEN an unauthenticated user accesses a protected page, THE Admin_Panel SHALL redirect to the login page
7. WHEN an Admin_User clicks logout, THE Admin_Panel SHALL destroy the session and redirect to login
8. WHEN a session exceeds 30 minutes of inactivity, THE Admin_Panel SHALL automatically log out the Admin_User
9. WHEN a successful login occurs, THE System SHALL regenerate the session ID

### Requirement 2: Dashboard Statistics

**User Story:** As an administrator, I want to view platform statistics at a glance, so that I can monitor overall platform health and activity.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display the total number of registered Platform_Users
2. THE Admin_Panel SHALL display the number of active Platform_Users with wallets
3. THE Admin_Panel SHALL display the total trading volume
4. THE Admin_Panel SHALL present statistics in card format with icons
5. THE Admin_Panel SHALL display the current Admin_User's name in the header

### Requirement 3: User Management and Monitoring

**User Story:** As an administrator, I want to manage user accounts comprehensively, so that I can maintain platform integrity and handle user issues effectively.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a paginated list of all Platform_Users with 20 users per page as default
2. WHEN an Admin_User enters a search term, THE Admin_Panel SHALL filter Platform_Users by name, email, or username
3. THE Admin_Panel SHALL display Platform_Users in a table with sortable columns
4. WHEN an Admin_User clicks a user ID or name, THE Admin_Panel SHALL navigate to the detailed profile page
5. THE Admin_Panel SHALL allow editing of Platform_User information including name, email, phone, and country
6. THE Admin_Panel SHALL allow changing a Platform_User's password
7. WHEN an Admin_User promotes a regular Platform_User, THE System SHALL grant admin privileges
8. WHEN an Admin_User demotes an admin Platform_User, THE System SHALL revoke admin privileges
9. WHEN an Admin_User deletes a Platform_User account, THE Admin_Panel SHALL require confirmation
10. THE Admin_Panel SHALL display Platform_User wallets, KYC status, and stakings on the detail page
11. THE Admin_Panel SHALL display KYC status badges as pending, approved, or rejected
12. THE Admin_Panel SHALL allow filtering Platform_Users by status: active, suspended, or banned
13. THE Admin_Panel SHALL allow filtering Platform_Users by balance range with minimum and maximum values
14. THE Admin_Panel SHALL allow filtering Platform_Users by signup date range with from and to dates
15. WHEN an Admin_User suspends a Platform_User account, THE Admin_Panel SHALL require a mandatory reason field
16. WHEN an Admin_User bans a Platform_User account, THE Admin_Panel SHALL require a mandatory reason field
17. THE Admin_Panel SHALL allow reactivating suspended or banned Platform_User accounts
18. THE Admin_Panel SHALL display a Platform_User's complete transaction history on the detail page
19. THE Admin_Panel SHALL display a Platform_User's complete trade history on the detail page
20. WHEN viewing a suspended or banned Platform_User, THE Admin_Panel SHALL display the reason and timestamp

### Requirement 4: KYC Verification Management

**User Story:** As an administrator, I want to review and process KYC verifications, so that I can ensure regulatory compliance and verify user identities.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display pending KYC_Submissions by default
2. THE Admin_Panel SHALL display the count of pending KYC_Submissions in the sidebar navigation
3. THE Admin_Panel SHALL provide tab navigation to switch between pending and all KYC_Submissions
4. THE Admin_Panel SHALL display KYC_Submission details including document type and user information
5. WHEN an Admin_User approves a KYC_Submission, THE System SHALL update the status to approved
6. WHEN an Admin_User rejects a KYC_Submission, THE Admin_Panel SHALL require a mandatory reason input
7. THE Admin_Panel SHALL display KYC status with color-coded badges
8. THE Admin_Panel SHALL allow filtering KYC_Submissions by status: pending, approved, or rejected

### Requirement 5: Deposit Address Management

**User Story:** As an administrator, I want to manage cryptocurrency deposit addresses, so that Platform_Users can deposit funds to the platform.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a list of all deposit addresses
2. WHEN an Admin_User adds a new deposit address, THE Admin_Panel SHALL present a modal form
3. THE Admin_Panel SHALL allow editing existing deposit addresses
4. THE Admin_Panel SHALL allow enabling or disabling deposit addresses via toggle
5. WHEN an Admin_User deletes a deposit address, THE Admin_Panel SHALL require confirmation
6. THE Admin_Panel SHALL provide one-click copy-to-clipboard functionality for addresses
7. THE Admin_Panel SHALL allow filtering addresses by cryptocurrency asset via dropdown
8. THE Admin_Panel SHALL display the network name for each address

### Requirement 6: Financial Transaction Controls - Deposits

**User Story:** As an administrator, I want to review and approve all deposit requests, so that I can prevent fraudulent deposits and ensure transaction legitimacy.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a deposit approval queue for manual and crypto deposits
2. WHEN an Admin_User approves a pending deposit, THE Admin_Panel SHALL require confirmation
3. WHEN an Admin_User rejects a pending deposit, THE Admin_Panel SHALL require a mandatory reason field
4. THE Admin_Panel SHALL display deposit Financial_Transaction details including amount, cryptocurrency, network, address, and transaction ID
5. THE Admin_Panel SHALL display the count of pending deposits in the sidebar navigation
6. THE Admin_Panel SHALL allow filtering deposits by status: pending, approved, or rejected
7. THE Admin_Panel SHALL allow filtering deposits by cryptocurrency asset
8. THE Admin_Panel SHALL allow filtering deposits by date range

### Requirement 7: Financial Transaction Controls - Withdrawals

**User Story:** As an administrator, I want to manually approve all withdrawal requests, so that I can prevent fraud and unauthorized fund transfers.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a withdrawal approval queue for all withdrawal requests
2. THE System SHALL NOT auto-approve any withdrawals
3. WHEN an Admin_User approves a pending withdrawal, THE Admin_Panel SHALL require confirmation
4. WHEN an Admin_User rejects a pending withdrawal, THE Admin_Panel SHALL require a mandatory reason field
5. THE Admin_Panel SHALL display withdrawal Financial_Transaction details including amount, cryptocurrency, destination address, and network
6. THE Admin_Panel SHALL display the count of pending withdrawals in the sidebar navigation
7. THE Admin_Panel SHALL allow filtering withdrawals by status: pending, approved, or rejected
8. THE Admin_Panel SHALL allow filtering withdrawals by cryptocurrency asset
9. THE Admin_Panel SHALL allow filtering withdrawals by date range

### Requirement 8: Manual Balance Adjustments

**User Story:** As an administrator, I want to manually adjust user balances with full audit trails, so that I can correct errors or handle special cases while maintaining accountability.

#### Acceptance Criteria

1. WHEN an Admin_User adjusts a Platform_User balance, THE Admin_Panel SHALL require a mandatory reason field
2. THE Admin_Panel SHALL display balance adjustment history with admin name, timestamp, amount, and reason
3. WHEN an Admin_User submits a balance adjustment, THE Admin_Panel SHALL require confirmation
4. THE System SHALL record all balance adjustments in the Audit_Log

### Requirement 9: Copy Trading Trader Applications

**User Story:** As an administrator, I want to review and approve trader applications, so that I can ensure only qualified users become copy trading signal providers.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a list of "become a trader" applications
2. WHEN an Admin_User approves a trader application, THE Admin_Panel SHALL require confirmation
3. WHEN an Admin_User rejects a trader application, THE Admin_Panel SHALL require a mandatory reason field
4. THE Admin_Panel SHALL display trader application details including user information, trading history, and performance statistics
5. WHEN an Admin_User approves a trader, THE Admin_Panel SHALL allow setting a profit-share percentage
6. THE Admin_Panel SHALL allow editing the profit-share percentage for existing traders
7. THE Admin_Panel SHALL display the count of pending trader applications in the sidebar navigation

### Requirement 10: Copy Trading Position Management

**User Story:** As an administrator, I want to monitor and manage copy trading relationships, so that I can intervene when necessary to protect users or maintain platform integrity.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a list of active Copy_Trading_Positions across all Platform_Users
2. THE Admin_Panel SHALL allow filtering Copy_Trading_Positions by trader
3. THE Admin_Panel SHALL allow filtering Copy_Trading_Positions by follower
4. WHEN an Admin_User force-closes a Copy_Trading_Position, THE Admin_Panel SHALL require a mandatory reason
5. WHEN an Admin_User pauses a trader, THE Admin_Panel SHALL require a mandatory reason and prevent new followers
6. WHEN an Admin_User resumes a paused trader, THE Admin_Panel SHALL require confirmation
7. THE Admin_Panel SHALL display trader performance metrics including total followers, total volume, and profit/loss

### Requirement 11: Investment Package Management

**User Story:** As an administrator, I want to create and manage investment packages, so that Platform_Users have structured investment opportunities.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a list of all Investment_Packages
2. WHEN an Admin_User creates a new Investment_Package, THE Admin_Panel SHALL require name, ROI percentage, duration, minimum amount, and maximum amount
3. THE Admin_Panel SHALL allow editing existing Investment_Packages
4. WHEN an Admin_User deletes an Investment_Package with active investments, THE Admin_Panel SHALL prevent deletion
5. WHEN an Admin_User deletes an Investment_Package with no active investments, THE Admin_Panel SHALL require confirmation
6. THE Admin_Panel SHALL allow enabling or disabling Investment_Package availability

### Requirement 12: Active Investment Monitoring

**User Story:** As an administrator, I want to monitor and manage active user investments, so that I can ensure proper payout execution and handle exceptional cases.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a list of active user investments
2. THE Admin_Panel SHALL allow filtering active investments by Investment_Package
3. THE Admin_Panel SHALL allow filtering active investments by Platform_User
4. THE Admin_Panel SHALL allow filtering active investments by status: active, completed, or cancelled
5. THE Admin_Panel SHALL display the investment payout schedule for each investment
6. WHEN an Admin_User triggers a manual payout, THE Admin_Panel SHALL require confirmation
7. WHEN an Admin_User overrides a payout amount, THE Admin_Panel SHALL require a mandatory reason field
8. WHEN an Admin_User cancels an active investment, THE Admin_Panel SHALL require a mandatory reason field
9. THE Admin_Panel SHALL display investment statistics including total invested, total paid out, and active investment count

### Requirement 13: Announcements and Banners

**User Story:** As an administrator, I want to create and manage site-wide announcements, so that I can communicate important information to all Platform_Users.

#### Acceptance Criteria

1. THE Admin_Panel SHALL allow creating site-wide announcements with title and content
2. THE Admin_Panel SHALL allow editing existing announcements
3. WHEN an Admin_User deletes an announcement, THE Admin_Panel SHALL require confirmation
4. THE Admin_Panel SHALL allow enabling or disabling announcement visibility
5. THE Admin_Panel SHALL allow setting announcement display priority or order
6. THE Admin_Panel SHALL allow setting announcement type as info, warning, success, or danger
7. THE Admin_Panel SHALL allow scheduling announcement start and end dates

### Requirement 14: Email Template Management

**User Story:** As an administrator, I want to customize email templates, so that Platform_Users receive branded and appropriate communications.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a list of email and notification templates
2. THE Admin_Panel SHALL allow editing email template content including subject and body with variables
3. THE Admin_Panel SHALL provide preview functionality for email templates with sample data
4. THE Admin_Panel SHALL allow resetting an email template to default
5. THE Admin_Panel SHALL display available template variables for each template type

### Requirement 15: Support Ticket System

**User Story:** As an administrator, I want to manage support tickets, so that I can respond to Platform_User issues and questions effectively.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a support ticket inbox with unread count
2. THE Admin_Panel SHALL allow filtering support tickets by status: open, pending, resolved, or closed
3. THE Admin_Panel SHALL allow filtering support tickets by category
4. THE Admin_Panel SHALL display support ticket details and conversation history
5. THE Admin_Panel SHALL allow replying to support tickets
6. WHEN an Admin_User closes a support ticket, THE Admin_Panel SHALL allow an optional resolution note
7. THE Admin_Panel SHALL allow assigning support tickets to specific Admin_Users
8. THE Admin_Panel SHALL display unread ticket count in the sidebar navigation

### Requirement 16: Admin Action Audit Log

**User Story:** As a platform operator, I want a complete audit trail of all administrative actions, so that I can maintain accountability and investigate any issues or disputes.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display an Audit_Log with pagination
2. THE System SHALL record all administrative actions including who performed them, what was done, when it occurred, and the IP address
3. THE Admin_Panel SHALL allow filtering the Audit_Log by Admin_User
4. THE Admin_Panel SHALL allow filtering the Audit_Log by action type: approval, rejection, modification, or deletion
5. THE Admin_Panel SHALL allow filtering the Audit_Log by date range
6. THE Admin_Panel SHALL allow searching the Audit_Log by keyword or user ID
7. THE Admin_Panel SHALL allow exporting the Audit_Log to CSV format for compliance reporting

### Requirement 17: Platform Statistics and Reporting

**User Story:** As an administrator, I want comprehensive platform statistics, so that I can understand business performance and make informed decisions.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a platform-wide statistics dashboard
2. THE Admin_Panel SHALL display total deposits for all-time and time-filtered periods
3. THE Admin_Panel SHALL display total withdrawals for all-time and time-filtered periods
4. THE Admin_Panel SHALL display active user count with trend indicators
5. THE Admin_Panel SHALL display platform profit and loss exposure metrics
6. THE Admin_Panel SHALL display transaction velocity metrics per Platform_User

### Requirement 18: Suspicious Activity Detection and Management

**User Story:** As an administrator, I want automated fraud detection alerts, so that I can identify and prevent fraudulent activity before it causes significant harm.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a Suspicious_Activity_Flag dashboard
2. THE System SHALL flag rapid withdrawal patterns when multiple withdrawals occur within a short timeframe
3. THE System SHALL flag multiple Platform_User accounts originating from the same IP address
4. THE System SHALL flag unusual trading patterns including volume spikes and abnormal profit rates
5. THE Admin_Panel SHALL display flagged Platform_Users with calculated risk scores
6. WHEN an Admin_User dismisses a Suspicious_Activity_Flag, THE Admin_Panel SHALL require a reason
7. WHEN an Admin_User escalates a Suspicious_Activity_Flag, THE Admin_Panel SHALL require a reason
8. WHEN a balance adjustment exceeds a predefined threshold, THE System SHALL create an alert

### Requirement 19: User Interface Standards

**User Story:** As an administrator, I want a consistent and responsive user interface, so that I can efficiently navigate and use the admin panel on any device.

#### Acceptance Criteria

1. THE Admin_Panel SHALL use responsive design for desktop, tablet, and mobile devices
2. THE Admin_Panel SHALL display sidebar navigation on the left side
3. THE Admin_Panel SHALL highlight the active navigation link
4. THE Admin_Panel SHALL display a header with the Admin_User's name and logout button
5. WHILE data is loading, THE Admin_Panel SHALL display loading indicators
6. WHEN an error occurs, THE Admin_Panel SHALL display error messages in alert boxes
7. WHEN a destructive action is requested, THE Admin_Panel SHALL display confirmation dialogs
8. WHEN a successful action completes, THE Admin_Panel SHALL display toast notifications
9. THE Admin_Panel SHALL maintain consistent styling across all pages

## Non-Functional Requirements

### Requirement 20: Performance

**User Story:** As an administrator, I want fast page loads and responsive interactions, so that I can work efficiently without delays.

#### Acceptance Criteria

1. THE Admin_Panel SHALL load pages within 2 seconds under normal network conditions
2. THE Admin_Panel SHALL render table data within 3 seconds
3. THE Admin_Panel SHALL timeout API requests after 30 seconds

### Requirement 21: Security

**User Story:** As a platform operator, I want robust security measures, so that sensitive data and operations are protected from unauthorized access.

#### Acceptance Criteria

1. THE Admin_Panel SHALL check authentication on all protected pages
2. THE Admin_Panel SHALL include authentication tokens in all API calls
3. WHEN the System returns a 401 unauthorized response, THE Admin_Panel SHALL automatically log out the Admin_User
4. THE Admin_Panel SHALL escape all output to prevent XSS attacks
5. THE Admin_Panel SHALL implement CSRF protection for all forms
6. WHEN an Admin_User logs in successfully, THE System SHALL regenerate the session ID

### Requirement 22: Usability

**User Story:** As an administrator, I want an intuitive interface with clear guidance, so that I can perform tasks correctly without confusion.

#### Acceptance Criteria

1. THE Admin_Panel SHALL provide intuitive navigation structure
2. THE Admin_Panel SHALL use clear button labels and actions
3. WHEN an error occurs, THE Admin_Panel SHALL display helpful error messages
4. THE Admin_Panel SHALL maintain consistent page layout across all sections

## Data Requirements

### User Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| first_name | string | First name |
| middle_name | string | Middle name (optional) |
| last_name | string | Last name |
| email | string | Email address (unique) |
| username | string | Username (unique) |
| phone | string | Phone number (optional) |
| gender | string | male/female/other (optional) |
| country | string | 2-letter country code (optional) |
| is_admin | boolean | Admin role flag |
| created_at | datetime | Registration date |

### KYC Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| user_id | integer | Reference to User |
| user | object | Nested user data |
| document_type | string | ID/Passport/Driver's License |
| document_number | string | Document number (masked) |
| status | string | pending/approved/rejected |
| submitted_at | datetime | Submission timestamp |
| reviewed_at | datetime | Review timestamp (optional) |
| reviewed_by | integer | Admin ID (optional) |
| admin_notes | string | Review notes (optional) |

### Deposit Address Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| crypto_asset_id | integer | Reference to CryptoAsset |
| crypto_asset | object | Nested asset data |
| address | string | Wallet address |
| label | string | Custom label (optional) |
| network | string | Network name |
| is_active | boolean | Enable/disable flag |
| created_at | datetime | Creation timestamp |

### Financial Transaction Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| user_id | integer | Reference to User |
| type | string | deposit/withdrawal |
| amount | decimal | Transaction amount |
| cryptocurrency | string | Asset symbol (BTC, ETH, USDT, etc.) |
| network | string | Network name |
| address | string | Wallet address |
| txid | string | Transaction hash (optional) |
| status | string | pending/approved/rejected |
| submitted_at | datetime | Submission timestamp |
| reviewed_at | datetime | Review timestamp (optional) |
| reviewed_by | integer | Admin ID (optional) |
| admin_notes | string | Review notes (optional) |

### Balance Adjustment Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| user_id | integer | Reference to User |
| admin_id | integer | Reference to Admin |
| amount | decimal | Adjustment amount (+ or -) |
| reason | string | Mandatory reason for adjustment |
| created_at | datetime | Adjustment timestamp |

### Trader Application Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| user_id | integer | Reference to User |
| status | string | pending/approved/rejected |
| profit_share_percentage | decimal | Profit share % (0-100) |
| trading_history | object | Historical trading data |
| submitted_at | datetime | Application timestamp |
| reviewed_at | datetime | Review timestamp (optional) |
| reviewed_by | integer | Admin ID (optional) |
| admin_notes | string | Review notes (optional) |

### Copy Trading Position Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| trader_id | integer | Reference to Trader User |
| follower_id | integer | Reference to Follower User |
| status | string | active/paused/closed |
| copy_amount | decimal | Amount allocated |
| created_at | datetime | Relationship start |
| closed_at | datetime | Relationship end (optional) |
| close_reason | string | Reason for closure (optional) |

### Investment Package Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| name | string | Package name |
| roi_percentage | decimal | ROI % return |
| duration_days | integer | Investment duration |
| min_amount | decimal | Minimum investment |
| max_amount | decimal | Maximum investment |
| is_active | boolean | Availability flag |
| created_at | datetime | Creation timestamp |

### Active Investment Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| user_id | integer | Reference to User |
| package_id | integer | Reference to Package |
| amount | decimal | Invested amount |
| status | string | active/completed/cancelled |
| start_date | datetime | Investment start |
| end_date | datetime | Investment end |
| next_payout_date | datetime | Next scheduled payout |
| total_paid_out | decimal | Total paid so far |
| cancel_reason | string | Cancellation reason (optional) |

### Announcement Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| title | string | Announcement title |
| content | text | Announcement content |
| type | string | info/warning/success/danger |
| priority | integer | Display order |
| is_active | boolean | Visibility flag |
| start_date | datetime | Display start (optional) |
| end_date | datetime | Display end (optional) |
| created_by | integer | Admin ID |
| created_at | datetime | Creation timestamp |

### Email Template Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| template_key | string | Template identifier |
| name | string | Template name |
| subject | string | Email subject with variables |
| body | text | Email body with variables |
| available_variables | array | List of available placeholders |
| updated_at | datetime | Last modification |
| updated_by | integer | Admin ID |

### Support Ticket Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| user_id | integer | Reference to User |
| category | string | Ticket category |
| subject | string | Ticket subject |
| status | string | open/pending/resolved/closed |
| priority | string | low/medium/high/urgent |
| assigned_to | integer | Admin ID (optional) |
| created_at | datetime | Ticket creation |
| updated_at | datetime | Last update |
| closed_at | datetime | Closure timestamp (optional) |
| messages | array | Conversation history |

### Audit Log Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| admin_id | integer | Reference to Admin |
| action_type | string | Action category |
| action_description | string | Human-readable description |
| target_type | string | Affected entity type |
| target_id | integer | Affected entity ID |
| ip_address | string | Admin's IP address |
| created_at | datetime | Action timestamp |

### Suspicious Activity Flag Data (from API)

| Field | Type | Description |
|-------|------|-------------|
| id | integer | Unique identifier |
| user_id | integer | Reference to User |
| flag_type | string | Type of suspicious activity |
| risk_score | integer | Calculated risk (0-100) |
| details | text | Flag details |
| status | string | pending/dismissed/escalated |
| created_at | datetime | Flag creation |
| reviewed_by | integer | Admin ID (optional) |
| reviewed_at | datetime | Review timestamp (optional) |

## Integration Requirements

### Backend API Integration

All admin features consume the existing Laravel API endpoints:

| Method | Endpoint | Used For |
|--------|----------|----------|
| POST | /api/v1/auth/login | Admin authentication |
| POST | /api/v1/auth/logout | Admin logout |
| GET | /api/v1/admin/dashboard | Dashboard stats |
| GET | /api/v1/admin/users | User list with pagination |
| GET | /api/v1/admin/users/{id} | User details |
| PUT | /api/v1/admin/users/{id} | Update user |
| DELETE | /api/v1/admin/users/{id} | Delete user |
| POST | /api/v1/admin/users/{id}/promote | Make admin |
| POST | /api/v1/admin/users/{id}/demote | Remove admin |
| POST | /api/v1/admin/users/{id}/suspend | Suspend user account |
| POST | /api/v1/admin/users/{id}/ban | Ban user account |
| POST | /api/v1/admin/users/{id}/reactivate | Reactivate user account |
| GET | /api/v1/admin/users/{id}/transactions | User transaction history |
| GET | /api/v1/admin/users/{id}/trades | User trade history |
| GET | /api/v1/admin/kyc/pending | Pending KYC |
| GET | /api/v1/admin/kyc/all | All KYC |
| GET | /api/v1/admin/kyc/{id} | KYC details |
| POST | /api/v1/admin/kyc/{id}/approve | Approve KYC |
| POST | /api/v1/admin/kyc/{id}/reject | Reject KYC |
| GET | /api/v1/admin/deposit-addresses | Address list |
| POST | /api/v1/admin/deposit-addresses | Create address |
| PUT | /api/v1/admin/deposit-addresses/{id} | Update address |
| DELETE | /api/v1/admin/deposit-addresses/{id} | Delete address |
| GET | /api/v1/admin/deposits/pending | Pending deposits queue |
| POST | /api/v1/admin/deposits/{id}/approve | Approve deposit |
| POST | /api/v1/admin/deposits/{id}/reject | Reject deposit |
| GET | /api/v1/admin/withdrawals/pending | Pending withdrawals queue |
| POST | /api/v1/admin/withdrawals/{id}/approve | Approve withdrawal |
| POST | /api/v1/admin/withdrawals/{id}/reject | Reject withdrawal |
| POST | /api/v1/admin/users/{id}/adjust-balance | Manual balance adjustment |
| GET | /api/v1/admin/users/{id}/balance-history | Balance adjustment history |
| GET | /api/v1/admin/traders/applications | Trader applications |
| POST | /api/v1/admin/traders/{id}/approve | Approve trader application |
| POST | /api/v1/admin/traders/{id}/reject | Reject trader application |
| PUT | /api/v1/admin/traders/{id}/profit-share | Set/update profit share |
| GET | /api/v1/admin/copy-trading/positions | Active copy positions |
| POST | /api/v1/admin/copy-trading/{id}/close | Force-close position |
| POST | /api/v1/admin/traders/{id}/pause | Pause trader |
| POST | /api/v1/admin/traders/{id}/resume | Resume trader |
| GET | /api/v1/admin/investment-packages | Investment packages |
| POST | /api/v1/admin/investment-packages | Create package |
| PUT | /api/v1/admin/investment-packages/{id} | Update package |
| DELETE | /api/v1/admin/investment-packages/{id} | Delete package |
| GET | /api/v1/admin/investments | Active investments |
| POST | /api/v1/admin/investments/{id}/payout | Trigger payout |
| POST | /api/v1/admin/investments/{id}/cancel | Cancel investment |
| GET | /api/v1/admin/announcements | Announcements list |
| POST | /api/v1/admin/announcements | Create announcement |
| PUT | /api/v1/admin/announcements/{id} | Update announcement |
| DELETE | /api/v1/admin/announcements/{id} | Delete announcement |
| GET | /api/v1/admin/email-templates | Email templates |
| PUT | /api/v1/admin/email-templates/{id} | Update template |
| POST | /api/v1/admin/email-templates/{id}/reset | Reset to default |
| GET | /api/v1/admin/support-tickets | Support tickets |
| GET | /api/v1/admin/support-tickets/{id} | Ticket details |
| POST | /api/v1/admin/support-tickets/{id}/reply | Reply to ticket |
| POST | /api/v1/admin/support-tickets/{id}/close | Close ticket |
| POST | /api/v1/admin/support-tickets/{id}/assign | Assign ticket |
| GET | /api/v1/admin/audit-log | Audit log |
| POST | /api/v1/admin/audit-log/export | Export audit log |
| GET | /api/v1/admin/reports/statistics | Platform statistics |
| GET | /api/v1/admin/reports/suspicious-activity | Suspicious activity flags |
| POST | /api/v1/admin/suspicious-activity/{id}/dismiss | Dismiss flag |
| POST | /api/v1/admin/suspicious-activity/{id}/escalate | Escalate flag |

## Technical Constraints

- Must use pure PHP, HTML, CSS (no frameworks)
- Must integrate with existing Laravel backend
- Must use existing AdminController endpoints
- Must use Sanctum authentication
- Must be responsive (Bootstrap 5)
- No build step required (plain PHP files)
- Minimal JavaScript for interactivity only

## Out of Scope

The following are explicitly out of scope for this iteration:
- Two-factor authentication for admin users
- Advanced charting and data visualization
- Real-time notifications (WebSocket integration)
- Bulk operations (bulk user updates, bulk withdrawals)
- Custom reporting builder
- System health monitoring and alerting
- Database backup/restore functionality
- API rate limiting configuration