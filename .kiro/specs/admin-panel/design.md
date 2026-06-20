# ApexTrade Admin Panel - Technical Design

## 1. Overview

The ApexTrade Admin Panel is a web-based administration interface for managing the ApexTrade cryptocurrency copy trading platform. It provides administrators with tools to manage users, KYC verifications, deposit addresses, and view platform statistics. Built with pure PHP, HTML, CSS, and minimal JavaScript for interactivity.

## 2. High-Level Design

### 2.1 System Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                     Admin Panel Frontend                         │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │                    HTML/PHP Pages                        │    │
│  │  ┌──────────┐ ┌──────────┐ ┌────────────────────────┐  │    │
│  │  │  Layout  │ │  Pages   │ │      Components        │  │    │
│  │  │ Template │ │ (.php)   │ │      (.php included)   │  │    │
│  │  └──────────┘ └──────────┘ └────────────────────────┘  │    │
│  └─────────────────────────────────────────────────────────┘    │
│                          │                                       │
│                          ▼                                       │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │              CSS Stylesheet                             │    │
│  │         (Custom + Bootstrap/Tailwind)                   │    │
│  └─────────────────────────────────────────────────────────┘    │
│                          │                                       │
│                          ▼                                       │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │              JavaScript (Vanilla)                       │    │
│  │     (AJAX calls, form validation, UI interactions)      │    │
│  └─────────────────────────────────────────────────────────┘    │
│                          │                                       │
│                          ▼                                       │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │              ApexTrade Backend API                       │    │
│  │         /api/v1/admin/* Endpoints                        │    │
│  └─────────────────────────────────────────────────────────┘    │
└─────────────────────────────────────────────────────────────────┘
```

### 2.2 Tech Stack

| Layer | Technology | Justification |
|-------|------------|---------------|
| Backend | PHP 8.0+ | Existing Laravel backend, consistent stack |
| Frontend | HTML5 + CSS3 | Simple, no build step needed |
| CSS Framework | Bootstrap 5 | Pre-built components, responsive |
| JavaScript | Vanilla JS + jQuery (optional) | Lightweight, simple AJAX |
| HTTP Client | cURL in PHP | Direct API calls from backend |

### 2.3 File Structure

```
admin-panel/
├── index.php                 # Login page
├── dashboard.php             # Dashboard overview
├── users.php                 # User management list
├── user-detail.php?id=1      # User detail/edit page
├── kyc.php                   # KYC management
├── kyc-detail.php?id=1       # KYC review page
├── addresses.php             # Deposit addresses management
├── logout.php                # Logout handler
├── api.php                   # API client wrapper
├── assets/
│   ├── css/
│   │   ├── bootstrap.min.css
│   │   ├── bootstrap-icons.css
│   │   └── admin.css         # Custom admin styles
│   ├── js/
│   │   ├── bootstrap.bundle.min.js
│   │   └── admin.js          # Custom admin scripts
│   └── images/
├── includes/
│   ├── header.php            # Common header
│   ├── sidebar.php           # Sidebar navigation
│   ├── footer.php            # Common footer
│   ├── auth.php              # Authentication check
│   └── api-client.php        # API client functions
└── config.php                # Configuration
```

### 2.4 Authentication Flow

```
1. Admin accesses admin panel
2. Check if logged in (session check)
3. If not logged in → redirect to index.php (login)
4. Login form submits to login-handler.php
5. Validate credentials via API /api/v1/auth/login
6. On success → store session, redirect to dashboard.php
7. On failure → show error message
8. Logout → destroy session, redirect to index.php
```

### 2.5 API Integration

**API Client (PHP cURL Wrapper):**

```php
class ApiClient {
    private $baseUrl = '/api/v1';
    private $token;
    
    public function __construct($token) {
        $this->token = $token;
    }
    
    public function get($endpoint, $params = []) {
        // Build URL with query params
        // Set Authorization header
        // Make GET request via cURL
        // Return response
    }
    
    public function post($endpoint, $data) {
        // Set headers and data
        // Make POST request via cURL
        // Return response
    }
    
    public function put($endpoint, $data) {
        // Set headers and data
        // Make PUT request via cURL
        // Return response
    }
    
    public function delete($endpoint) {
        // Make DELETE request via cURL
        // Return response
    }
}
```

**Available Endpoints:**

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/dashboard` | Dashboard statistics |
| GET | `/admin/users` | Paginated user list |
| GET | `/admin/users/{id}` | Single user details |
| PUT | `/admin/users/{id}` | Update user |
| DELETE | `/admin/users/{id}` | Delete user |
| POST | `/admin/users/{id}/promote` | Promote to admin |
| POST | `/admin/users/{id}/demote` | Demote from admin |
| GET | `/admin/kyc/pending` | Pending KYC list |
| GET | `/admin/kyc/all` | All KYC records |
| GET | `/admin/kyc/{id}` | KYC details |
| POST | `/admin/kyc/{id}/approve` | Approve KYC |
| POST | `/admin/kyc/{id}/reject` | Reject KYC |
| GET | `/admin/deposit-addresses` | Deposit addresses |
| POST | `/admin/deposit-addresses` | Create address |
| PUT | `/admin/deposit-addresses/{id}` | Update address |
| DELETE | `/admin/deposit-addresses/{id}` | Delete address |

## 3. Low-Level Design

### 3.1 Page Specifications

#### 3.1.1 Login Page (index.php)

```html
<!-- Structure -->
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4>ApexTrade Admin</h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="login-handler.php">
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
```

#### 3.1.2 Dashboard (dashboard.php)

```html
<!-- Stats Cards Row -->
<div class="row">
    <div class="col-md-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5>Total Users</h5>
                <h3><?php echo $stats['total_users'] ?? 0; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5>Active Users</h5>
                <h3><?php echo $stats['active_users'] ?? 0; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5>Total Volume</h5>
                <h3>$<?php echo number_format($stats['total_volume'] ?? 0, 2); ?></h3>
            </div>
        </div>
    </div>
</div>
```

#### 3.1.3 Users List (users.php)

```html
<!-- Search and Filter -->
<div class="row mb-3">
    <div class="col-md-6">
        <input type="text" id="searchInput" class="form-control" placeholder="Search users...">
    </div>
    <div class="col-md-6">
        <button class="btn btn-primary" onclick="searchUsers()">Search</button>
    </div>
</div>

<!-- Users Table -->
<table class="table table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>KYC</th>
            <th>Joined</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody id="usersTableBody">
        <!-- Populated via PHP loop -->
    </tbody>
</table>

<!-- Pagination -->
<nav>
    <ul class="pagination">
        <!-- Populated dynamically -->
    </ul>
</nav>
```

#### 3.1.4 KYC Management (kyc.php)

```html
<!-- Tabs for Status Filter -->
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link active" href="?status=pending">Pending</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="?status=all">All</a>
    </li>
</ul>

<!-- KYC Table -->
<table class="table table-hover">
    <thead>
        <tr>
            <th>ID</th>
            <th>User</th>
            <th>Document Type</th>
            <th>Submitted</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <!-- PHP loop through KYC records -->
    </tbody>
</table>
```

#### 3.1.5 Deposit Addresses (addresses.php)

```html
<!-- Add New Button -->
<div class="mb-3">
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addAddressModal">
        Add New Address
    </button>
</div>

<!-- Addresses Table -->
<table class="table">
    <thead>
        <tr>
            <th>Asset</th>
            <th>Network</th>
            <th>Address</th>
            <th>Label</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <!-- PHP loop through addresses -->
    </tbody>
</table>
```

### 3.2 Common Layout Template

```php
<!-- includes/header.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ApexTrade Admin</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/admin.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">ApexTrade Admin</a>
            <div class="d-flex">
                <span class="navbar-text me-3">Welcome, <?php echo $adminName; ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>
```

```php
<!-- includes/sidebar.php -->
<div class="sidebar">
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?php echo $page === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">
                Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $page === 'users' ? 'active' : ''; ?>" href="users.php">
                Users
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $page === 'kyc' ? 'active' : ''; ?>" href="kyc.php">
                KYC Verification
                <?php if ($pendingKycCount > 0): ?>
                    <span class="badge bg-danger"><?php echo $pendingKycCount; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $page === 'addresses' ? 'active' : ''; ?>" href="addresses.php">
                Deposit Addresses
            </a>
        </li>
    </ul>
</div>
```

### 3.3 API Client Implementation

```php
<?php
// includes/api-client.php

class AdminApiClient {
    private $baseUrl;
    private $token;
    
    public function __construct() {
        $this->baseUrl = rtrim(getenv('APP_URL') ?: 'http://localhost', '/') . '/api/v1';
        $this->token = $_SESSION['admin_token'] ?? null;
    }
    
    private function makeRequest($method, $endpoint, $data = null) {
        $url = $this->baseUrl . $endpoint;
        
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        
        if ($this->token) {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        switch (strtoupper($method)) {
            case 'POST':
                curl_setopt($ch, CURLOPT_POST, true);
                if ($data) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                }
                break;
            case 'PUT':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                if ($data) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                }
                break;
            case 'DELETE':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
                break;
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            curl_close($ch);
            throw new Exception('API request failed: ' . curl_error($ch));
        }
        
        curl_close($ch);
        
        if ($httpCode === 401) {
            session_destroy();
            header('Location: index.php');
            exit;
        }
        
        return json_decode($response, true);
    }
    
    // Dashboard
    public function getDashboard() {
        return $this->makeRequest('GET', '/admin/dashboard');
    }
    
    // Users
    public function getUsers($params = []) {
        $query = http_build_query($params);
        return $this->makeRequest('GET', '/admin/users?' . $query);
    }
    
    public function getUser($id) {
        return $this->makeRequest('GET', "/admin/users/{$id}");
    }
    
    public function updateUser($id, $data) {
        return $this->makeRequest('PUT', "/admin/users/{$id}", $data);
    }
    
    public function deleteUser($id) {
        return $this->makeRequest('DELETE', "/admin/users/{$id}");
    }
    
    public function promoteUser($id) {
        return $this->makeRequest('POST', "/admin/users/{$id}/promote");
    }
    
    public function demoteUser($id) {
        return $this->makeRequest('POST', "/admin/users/{$id}/demote");
    }
    
    // KYC
    public function getPendingKyc() {
        return $this->makeRequest('GET', '/admin/kyc/pending');
    }
    
    public function getAllKyc($params = []) {
        $query = http_build_query($params);
        return $this->makeRequest('GET', '/admin/kyc/all?' . $query);
    }
    
    public function getKyc($id) {
        return $this->makeRequest('GET', "/admin/kyc/{$id}");
    }
    
    public function approveKyc($id, $notes = null) {
        $data = [];
        if ($notes) $data['admin_notes'] = $notes;
        return $this->makeRequest('POST', "/admin/kyc/{$id}/approve", $data);
    }
    
    public function rejectKyc($id, $notes) {
        return $this->makeRequest('POST', "/admin/kyc/{$id}/reject", [
            'admin_notes' => $notes
        ]);
    }
    
    // Deposit Addresses
    public function getDepositAddresses() {
        return $this->makeRequest('GET', '/admin/deposit-addresses');
    }
    
    public function createDepositAddress($data) {
        return $this->makeRequest('POST', '/admin/deposit-addresses', $data);
    }
    
    public function updateDepositAddress($id, $data) {
        return $this->makeRequest('PUT', "/admin/deposit-addresses/{$id}", $data);
    }
    
    public function deleteDepositAddress($id) {
        return $this->makeRequest('DELETE', "/admin/deposit-addresses/{$id}");
    }
}
```

### 3.4 JavaScript Functionality

```javascript
// assets/js/admin.js

// Search functionality
function searchUsers() {
    const searchTerm = document.getElementById('searchInput').value;
    window.location.href = 'users.php?search=' + encodeURIComponent(searchTerm);
}

// Confirm dialog helper
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item?');
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        alert('Copied to clipboard!');
    }, function(err) {
        console.error('Could not copy text: ', err);
    });
}

// AJAX request helper
function apiRequest(url, method = 'GET', data = null) {
    return fetch(url, {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'Authorization': 'Bearer ' + getToken()
        },
        body: data ? JSON.stringify(data) : null
    }).then(response => response.json());
}

// Get token from storage
function getToken() {
    return localStorage.getItem('admin_token');
}

// Show toast notification
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast align-items-center border-0 bg-${type} text-white`;
    toast.innerHTML = `<div class="d-flex"><div class="toast-body">${message}</div></div>`;
    toastContainer.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
}
```

### 3.5 CSS Styling

```css
/* assets/css/admin.css */

body {
    background-color: #f8f9fa;
}

/* Sidebar */
.sidebar {
    min-height: calc(100vh - 56px);
    background-color: #343a40;
    padding: 20px 0;
}

.sidebar .nav-link {
    color: rgba(255, 255, 255, 0.75);
    padding: 10px 20px;
}

.sidebar .nav-link:hover,
.sidebar .nav-link.active {
    color: #fff;
    background-color: rgba(255, 255, 255, 0.1);
}

/* Cards */
.card {
    border: none;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

/* Tables */
.table {
    background-color: #fff;
    border-radius: 10px;
    overflow: hidden;
}

/* Buttons */
.btn-action {
    padding: 5px 10px;
    margin: 2px;
}

/* Status badges */
.badge-pending {
    background-color: #ffc107;
    color: #000;
}

.badge-approved {
    background-color: #28a745;
    color: #fff;
}

.badge-rejected {
    background-color: #dc3545;
    color: #fff;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .sidebar {
        min-height: auto;
        padding: 10px;
    }
    
    .sidebar .nav {
        flex-direction: row;
        flex-wrap: wrap;
    }
}
```

## 4. UI/UX Specifications

### 4.1 Color Scheme

| Element | Color |
|---------|-------|
| Primary | #0d6efd (Bootstrap Blue) |
| Secondary | #6c757d (Bootstrap Gray) |
| Success | #198754 (Bootstrap Green) |
| Danger | #dc3545 (Bootstrap Red) |
| Warning | #ffc107 (Bootstrap Yellow) |
| Info | #0dcaf0 (Bootstrap Cyan) |
| Background | #f8f9fa (Light Gray) |
| Sidebar | #343a40 (Dark Gray) |

### 4.2 Component States

- **Loading**: Show spinner or "Loading..." text
- **Error**: Red alert box with error message
- **Empty**: "No records found" message
- **Success**: Green toast notification
- **Confirm**: Modal dialog for destructive actions

## 5. Security Considerations

1. **Session Management**: Use PHP sessions for authentication
2. **Session Timeout**: Auto-logout after 30 minutes of inactivity
3. **CSRF Protection**: Add CSRF tokens to all forms
4. **Input Sanitization**: Escape all output with htmlspecialchars()
5. **API Token**: Store in session, never expose to client
6. **Direct Access Prevention**: Include auth check in every page

## 6. Session Variables

```php
$_SESSION['admin_id']      // User ID
$_SESSION['admin_email']   // User email
$_SESSION['admin_name']    // Display name
$_SESSION['admin_token']   // API authentication token
$_SESSION['admin_login_time'] // Login timestamp
```

## 7. Error Handling

| Error Type | User Message | Action |
|------------|--------------|--------|
| 401 | Session expired. Please login again. | Redirect to login |
| 403 | You don't have permission to access this resource. | Show error page |
| 404 | The requested resource was not found. | Show 404 page |
| 500 | An error occurred. Please try again later. | Show error page |
| Validation errors | Display field-specific errors | Highlight fields |