# ApexTrade Admin Panel

## Overview
This is the administration interface for managing the ApexTrade platform. It provides tools to manage users, KYC verifications, deposit addresses, and view platform statistics.

## Structure

```
admin-panel/
├── dashboard.php          # Main dashboard with statistics
├── includes/
│   ├── header.php        # Common HTML head and navigation
│   ├── sidebar.php       # Sidebar navigation menu
│   ├── footer.php        # Common scripts and HTML footer
│   ├── auth.php          # Authentication check
│   └── api-client.php    # API client for backend communication
```

## Layout Template

All admin pages follow this structure:

```php
<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/api-client.php';

$page = 'pagename'; // For sidebar highlighting
$api = new AdminApiClient();

// Page logic here...

include 'includes/header.php';
?>

<?php include 'includes/sidebar.php'; ?>

<div class="col-md-10">
    <!-- Main content here -->
</div>

<?php include 'includes/footer.php'; ?>
```

## Features

### Dashboard (dashboard.php)
- Total Users count
- Active Users count
- Total Volume
- Pending KYC count
- Total Deposits/Withdrawals
- New Users (30 days)

### Components

#### Header (includes/header.php)
- HTML5 doctype and meta tags
- Bootstrap 5 CSS and Bootstrap Icons
- Navigation bar with admin name and logout button
- Opens container structure

#### Sidebar (includes/sidebar.php)
- Navigation menu with active page highlighting
- Links to Dashboard, Users, KYC, and Deposit Addresses
- Badge showing pending KYC count
- Bootstrap Icons for menu items

#### Footer (includes/footer.php)
- Closes container structure
- Includes Bootstrap JavaScript bundle
- Includes custom admin.js

#### Authentication (includes/auth.php)
- Session validation
- Redirects to login if not authenticated
- 30-minute session timeout
- Updates last activity time

#### API Client (includes/api-client.php)
- Handles all API communication
- Automatic token management
- Error handling with 401 auto-logout
- Methods for Dashboard, Users, KYC, and Deposit Addresses

## Usage

1. Make sure the backend API is running
2. Access the admin panel at: `http://localhost:8081/admin-panel/dashboard.php`
3. Log in with admin credentials
4. Navigate using the sidebar menu

## Requirements

- PHP 8.0+
- cURL extension enabled
- Session support enabled
- ApexTrade backend API running

## Next Steps

To complete the admin panel, you need to:
1. Create login page (index.php)
2. Create login handler (login-handler.php)
3. Create logout handler (logout.php)
4. Add Bootstrap CSS and JS assets
5. Create custom admin.css styles
6. Implement remaining pages (users.php, kyc.php, addresses.php)
