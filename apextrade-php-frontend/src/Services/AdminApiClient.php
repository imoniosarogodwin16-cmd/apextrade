<?php

namespace App\Services;

use App\Core\Session;

/**
 * Admin API Client
 * 
 * Wrapper for making authenticated requests to admin API endpoints
 * Handles authorization, error handling, and response parsing
 */
class AdminApiClient
{
    private $baseUrl;
    private $token;
    private $timeout = 30;
    private $lastError = null;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('api.base_url', 'http://localhost:8081/api/v1'), '/');
        $this->token = Session::get('bearer_token');
        $this->timeout = config('api.timeout', 30);
    }

    /**
     * Make HTTP request to API with comprehensive error handling
     * 
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param string $endpoint API endpoint path
     * @param array|null $data Request data for POST/PUT
     * @param array $params Query parameters for GET
     * @return array|null Response data or null on error
     */
    private function makeRequest(string $method, string $endpoint, ?array $data = null, array $params = []): ?array
    {
        $url = $this->baseUrl . $endpoint;
        
        // Add query parameters for GET requests
        if (!empty($params) && $method === 'GET') {
            $url .= '?' . http_build_query($params);
        }

        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, config('api.ssl_verify', true));
        
        // Set headers
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        
        if ($this->token) {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        // Set method and data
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
            case 'GET':
            default:
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        
        curl_close($ch);

        // Handle connection errors (curl errors)
        if ($curlError) {
            $this->lastError = 'Connection error: ' . $curlError;
            error_log('[API Error] Connection error on ' . $endpoint . ': ' . $curlError);
            return null;
        }

        // Handle 401 Unauthorized - session expired or invalid token
        if ($httpCode === 401) {
            $this->lastError = 'Session expired. Please log in again.';
            error_log('[API Error] 401 Unauthorized on ' . $endpoint);
            Session::clearAuth();
            header('Location: ' . url('admin/index.php'));
            exit;
        }

        // Parse response
        $responseData = json_decode($response, true);
        if (!is_array($responseData)) {
            $responseData = [];
        }
        
        // Handle HTTP error responses
        if ($httpCode >= 400) {
            $this->handleErrorResponse($httpCode, $responseData, $endpoint);
            return null;
        }

        return $responseData;
    }

    /**
     * Handle HTTP error responses with user-friendly messages
     * 
     * @param int $httpCode HTTP status code
     * @param array $responseData Response body data
     * @param string $endpoint API endpoint
     * @return void
     */
    private function handleErrorResponse(int $httpCode, array $responseData, string $endpoint): void
    {
        $errorMessage = $responseData['message'] ?? null;
        $errorCode = $responseData['code'] ?? null;

        // Log detailed error for debugging
        error_log('[API Error] HTTP ' . $httpCode . ' on ' . $endpoint . ': ' . ($errorMessage ?? 'Unknown error'));

        switch ($httpCode) {
            case 400:
                // Bad Request - validation or malformed request
                if (is_array($responseData['errors'] ?? null)) {
                    $errors = [];
                    foreach ($responseData['errors'] as $field => $fieldErrors) {
                        $errors[] = $fieldErrors[0] ?? $field;
                    }
                    $this->lastError = 'Validation error: ' . implode(', ', $errors);
                } else {
                    $this->lastError = $errorMessage ?? 'Invalid request. Please check your input.';
                }
                break;

            case 403:
                // Forbidden - permission denied
                $this->lastError = 'You do not have permission to perform this action.';
                error_log('[API Error] 403 Forbidden on ' . $endpoint);
                break;

            case 404:
                // Not Found
                $this->lastError = 'The requested resource was not found.';
                error_log('[API Error] 404 Not Found on ' . $endpoint);
                break;

            case 409:
                // Conflict - resource already exists or conflicting state
                $this->lastError = $errorMessage ?? 'This action cannot be completed due to a conflict.';
                error_log('[API Error] 409 Conflict on ' . $endpoint . ': ' . ($errorMessage ?? 'Unknown'));
                break;

            case 422:
                // Unprocessable Entity - validation errors
                if (is_array($responseData['errors'] ?? null)) {
                    $errors = [];
                    foreach ($responseData['errors'] as $field => $fieldErrors) {
                        $errors[] = is_array($fieldErrors) ? $fieldErrors[0] : $fieldErrors;
                    }
                    $this->lastError = implode(', ', $errors);
                } else {
                    $this->lastError = $errorMessage ?? 'Validation failed. Please check your input.';
                }
                error_log('[API Error] 422 Validation error on ' . $endpoint);
                break;

            case 429:
                // Too Many Requests - rate limiting
                $this->lastError = 'Too many requests. Please wait a moment and try again.';
                error_log('[API Error] 429 Rate limited on ' . $endpoint);
                break;

            case 500:
                // Internal Server Error
                $this->lastError = 'Server error occurred. Please try again later or contact support.';
                error_log('[API Error] 500 Server error on ' . $endpoint);
                break;

            case 503:
                // Service Unavailable
                $this->lastError = 'The service is temporarily unavailable. Please try again later.';
                error_log('[API Error] 503 Service unavailable');
                break;

            default:
                // Generic error for other 4xx and 5xx codes
                if ($httpCode >= 500) {
                    $this->lastError = 'A server error occurred. Please try again later.';
                    error_log('[API Error] ' . $httpCode . ' Server error on ' . $endpoint);
                } else {
                    $this->lastError = $errorMessage ?? 'Request failed. Please try again.';
                    error_log('[API Error] ' . $httpCode . ' Error on ' . $endpoint);
                }
        }
    }

    /**
     * Get last error message
     * 
     * @return string|null
     */
    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Check if last request had an error
     * 
     * @return bool
     */
    public function hasError(): bool
    {
        return $this->lastError !== null;
    }

    /**
     * Clear last error
     * 
     * @return void
     */
    public function clearError(): void
    {
        $this->lastError = null;
    }

    // ========================= USERS =========================

    /**
     * Get paginated list of users with optional filters
     * 
     * @param array $filters Filter parameters (search, status, balance_min, balance_max, signup_from, signup_to, page, per_page)
     * @return array|null
     */
    public function getUsers(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/users', null, $filters);
    }

    /**
     * Get single user details
     * 
     * @param int $userId
     * @return array|null
     */
    public function getUser(int $userId): ?array
    {
        return $this->makeRequest('GET', "/admin/users/{$userId}");
    }

    /**
     * Update user information
     * 
     * @param int $userId
     * @param array $data User data to update
     * @return array|null
     */
    public function updateUser(int $userId, array $data): ?array
    {
        return $this->makeRequest('PUT', "/admin/users/{$userId}", $data);
    }

    /**
     * Suspend user account
     * 
     * @param int $userId
     * @param string $reason Suspension reason
     * @return array|null
     */
    public function suspendUser(int $userId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/users/{$userId}/suspend", [
            'reason' => $reason
        ]);
    }

    /**
     * Ban user account
     * 
     * @param int $userId
     * @param string $reason Ban reason
     * @return array|null
     */
    public function banUser(int $userId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/users/{$userId}/ban", [
            'reason' => $reason
        ]);
    }

    /**
     * Reactivate suspended or banned user
     * 
     * @param int $userId
     * @return array|null
     */
    public function reactivateUser(int $userId): ?array
    {
        return $this->makeRequest('POST', "/admin/users/{$userId}/reactivate", []);
    }

    /**
     * Get user transaction history
     * 
     * @param int $userId
     * @param int $page
     * @param int $perPage
     * @return array|null
     */
    public function getUserTransactions(int $userId, int $page = 1, int $perPage = 10): ?array
    {
        return $this->makeRequest('GET', "/admin/users/{$userId}/transactions", null, [
            'page' => $page,
            'per_page' => $perPage
        ]);
    }

    /**
     * Get user trade history
     * 
     * @param int $userId
     * @param int $page
     * @param int $perPage
     * @return array|null
     */
    public function getUserTrades(int $userId, int $page = 1, int $perPage = 10): ?array
    {
        return $this->makeRequest('GET', "/admin/users/{$userId}/trades", null, [
            'page' => $page,
            'per_page' => $perPage
        ]);
    }

    /**
     * Adjust user balance with reason (Task 4.1)
     * 
     * @param int $userId
     * @param string $cryptocurrency
     * @param float $amount
     * @param string $reason
     * @return array|null
     */
    public function adjustUserBalance(int $userId, string $cryptocurrency, float $amount, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/users/{$userId}/adjust-balance", [
            'cryptocurrency' => $cryptocurrency,
            'amount' => $amount,
            'reason' => $reason
        ]);
    }

    // ========================= DEPOSITS =========================

    /**
     * Get paginated list of deposits with optional filters
     * 
     * @param array $filters Filter parameters (status, cryptocurrency, date_from, date_to, page, per_page)
     * @return array|null
     */
    public function getDeposits(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/deposits', null, $filters);
    }

    /**
     * Get single deposit details
     * 
     * @param int $depositId
     * @return array|null
     */
    public function getDeposit(int $depositId): ?array
    {
        return $this->makeRequest('GET', "/admin/deposits/{$depositId}");
    }

    /**
     * Approve a deposit
     * 
     * @param int $depositId
     * @param array $data Additional data (notes, etc)
     * @return array|null
     */
    public function approveDeposit(int $depositId, array $data = []): ?array
    {
        return $this->makeRequest('POST', "/admin/deposits/{$depositId}/approve", $data);
    }

    /**
     * Reject a deposit
     * 
     * @param int $depositId
     * @param string $reason Rejection reason
     * @return array|null
     */
    public function rejectDeposit(int $depositId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/deposits/{$depositId}/reject", [
            'reason' => $reason
        ]);
    }

    // ========================= WITHDRAWALS =========================

    /**
     * Get paginated list of withdrawals with optional filters
     * 
     * @param array $filters Filter parameters (status, cryptocurrency, date_from, date_to, page, per_page)
     * @return array|null
     */
    public function getWithdrawals(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/withdrawals', null, $filters);
    }

    /**
     * Get single withdrawal details
     * 
     * @param int $withdrawalId
     * @return array|null
     */
    public function getWithdrawal(int $withdrawalId): ?array
    {
        return $this->makeRequest('GET', "/admin/withdrawals/{$withdrawalId}");
    }

    /**
     * Approve a withdrawal
     * 
     * @param int $withdrawalId
     * @param array $data Additional data (notes, etc)
     * @return array|null
     */
    public function approveWithdrawal(int $withdrawalId, array $data = []): ?array
    {
        return $this->makeRequest('POST', "/admin/withdrawals/{$withdrawalId}/approve", $data);
    }

    /**
     * Reject a withdrawal
     * 
     * @param int $withdrawalId
     * @param string $reason Rejection reason
     * @return array|null
     */
    public function rejectWithdrawal(int $withdrawalId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/withdrawals/{$withdrawalId}/reject", [
            'reason' => $reason
        ]);
    }

    // ========================= DASHBOARD =========================

    /**
     * Get dashboard statistics
     * 
     * @return array|null
     */
    public function getDashboardStats(): ?array
    {
        return $this->makeRequest('GET', '/admin/dashboard');
    }

    /**
     * Get detailed platform statistics with filters
     * 
     * @param array $filters Filter parameters (period: all-time/last-30-days/last-7-days/custom-range, from_date, to_date)
     * @return array|null
     */
    public function getStatistics(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/reports/statistics', null, $filters);
    }

    // ========================= KYC =========================

    /**
     * Get pending KYC submissions
     * 
     * @param array $filters Additional filters
     * @return array|null
     */
    public function getPendingKyc(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/kyc/pending', null, $filters);
    }

    /**
     * Get all KYC submissions
     * 
     * @param array $filters Filter parameters (status, page, per_page)
     * @return array|null
     */
    public function getAllKyc(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/kyc', null, $filters);
    }

    /**
     * Get single KYC submission
     * 
     * @param int $kycId
     * @return array|null
     */
    public function getKyc(int $kycId): ?array
    {
        return $this->makeRequest('GET', "/admin/kyc/{$kycId}");
    }

    /**
     * Approve KYC submission
     * 
     * @param int $kycId
     * @param string|null $notes Admin notes
     * @return array|null
     */
    public function approveKyc(int $kycId, ?string $notes = null): ?array
    {
        $data = [];
        if ($notes) $data['admin_notes'] = $notes;
        return $this->makeRequest('POST', "/admin/kyc/{$kycId}/approve", $data);
    }

    /**
     * Reject KYC submission
     * 
     * @param int $kycId
     * @param string $reason Rejection reason
     * @return array|null
     */
    public function rejectKyc(int $kycId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/kyc/{$kycId}/reject", [
            'admin_notes' => $reason
        ]);
    }

    // ========================= TRADER APPLICATIONS =========================

    /**
     * Get trader applications
     * 
     * @param array $filters
     * @return ?array
     */
    public function getTraderApplications(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/trader-applications', null, $filters);
    }

    /**
     * Get single trader application
     * 
     * @param int $applicationId
     * @return ?array
     */
    public function getTraderApplication(int $applicationId): ?array
    {
        return $this->makeRequest('GET', "/admin/trader-applications/{$applicationId}");
    }

    /**
     * Approve trader application
     * 
     * @param int $applicationId
     * @param float $profitSharePercentage
     * @return ?array
     */
    public function approveTraderApplication(int $applicationId, float $profitSharePercentage): ?array
    {
        return $this->makeRequest('POST', "/admin/trader-applications/{$applicationId}/approve", [
            'profit_share_percentage' => $profitSharePercentage
        ]);
    }

    /**
     * Reject trader application
     * 
     * @param int $applicationId
     * @param string $reason
     * @return ?array
     */
    public function rejectTraderApplication(int $applicationId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/trader-applications/{$applicationId}/reject", [
            'admin_notes' => $reason
        ]);
    }

    // ========================= INVESTMENT PACKAGES =========================

    /**
     * Get all investment packages with optional filters
     * 
     * @param array $filters Filter parameters (page, per_page, status)
     * @return array|null
     */
    public function getInvestmentPackages(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/investment-packages', null, $filters);
    }

    /**
     * Get single investment package
     * 
     * @param int $packageId
     * @return array|null
     */
    public function getInvestmentPackage(int $packageId): ?array
    {
        return $this->makeRequest('GET', "/admin/investment-packages/{$packageId}");
    }

    /**
     * Create new investment package
     * 
     * @param array $data Package data
     * @return array|null
     */
    public function createInvestmentPackage(array $data): ?array
    {
        return $this->makeRequest('POST', '/admin/investment-packages', $data);
    }

    /**
     * Update investment package
     * 
     * @param int $packageId
     * @param array $data Package data to update
     * @return array|null
     */
    public function updateInvestmentPackage(int $packageId, array $data): ?array
    {
        return $this->makeRequest('PUT', "/admin/investment-packages/{$packageId}", $data);
    }

    /**
     * Delete investment package
     * 
     * @param int $packageId
     * @return array|null
     */
    public function deleteInvestmentPackage(int $packageId): ?array
    {
        return $this->makeRequest('DELETE', "/admin/investment-packages/{$packageId}");
    }

    /**
     * Toggle investment package status (enable/disable)
     * 
     * @param int $packageId
     * @return array|null
     */
    public function toggleInvestmentPackageStatus(int $packageId): ?array
    {
        return $this->makeRequest('POST', "/admin/investment-packages/{$packageId}/toggle-status", []);
    }

    // ========================= AUDIT LOG =========================

    /**
     * Get paginated audit log entries with optional filters
     * 
     * @param array $filters Filter parameters (admin_id, action_type, date_from, date_to, search, page, per_page)
     * @return array|null
     */
    public function getAuditLog(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/audit-log', null, $filters);
    }

    /**
     * Export audit log to CSV
     * 
     * @param array $filters Filter parameters
     * @return string|null CSV content or null on error
     */
    public function exportAuditLog(array $filters = []): ?string
    {
        $url = $this->baseUrl . '/admin/audit-log/export';
        
        if (!empty($filters)) {
            $url .= '?' . http_build_query($filters);
        }

        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, config('api.ssl_verify', true));
        
        $headers = [
            'Accept: text/csv',
        ];
        
        if ($this->token) {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        
        curl_close($ch);

        if ($curlError) {
            $this->lastError = 'Connection error: ' . $curlError;
            return null;
        }

        if ($httpCode === 401) {
            Session::clearAuth();
            header('Location: ' . url('admin/index.php'));
            exit;
        }

        if ($httpCode >= 400) {
            $this->lastError = 'Failed to export audit log (HTTP ' . $httpCode . ')';
            return null;
        }

        return $response;
    }

    // ========================= EMAIL TEMPLATES =========================

    /**
     * Get all email templates
     * 
     * @param array $filters Filter parameters (page, per_page)
     * @return array|null
     */
    public function getEmailTemplates(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/email-templates', null, $filters);
    }

    /**
     * Get single email template
     * 
     * @param int $templateId
     * @return array|null
     */
    public function getEmailTemplate(int $templateId): ?array
    {
        return $this->makeRequest('GET', "/admin/email-templates/{$templateId}");
    }

    /**
     * Update email template
     * 
     * @param int $templateId
     * @param array $data Template data (subject, body)
     * @return array|null
     */
    public function updateEmailTemplate(int $templateId, array $data): ?array
    {
        return $this->makeRequest('PUT', "/admin/email-templates/{$templateId}", $data);
    }

    /**
     * Reset email template to default
     * 
     * @param int $templateId
     * @return array|null
     */
    public function resetEmailTemplate(int $templateId): ?array
    {
        return $this->makeRequest('POST', "/admin/email-templates/{$templateId}/reset", []);
    }

    // ========================= ANNOUNCEMENTS =========================

    /**
     * Get all announcements with optional filters
     * 
     * @param array $filters Filter parameters (page, per_page, status, type)
     * @return array|null
     */
    public function getAnnouncements(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/announcements', null, $filters);
    }

    /**
     * Get single announcement
     * 
     * @param int $announcementId
     * @return array|null
     */
    public function getAnnouncement(int $announcementId): ?array
    {
        return $this->makeRequest('GET', "/admin/announcements/{$announcementId}");
    }

    /**
     * Create new announcement
     * 
     * @param array $data Announcement data
     * @return array|null
     */
    public function createAnnouncement(array $data): ?array
    {
        return $this->makeRequest('POST', '/admin/announcements', $data);
    }

    /**
     * Update announcement
     * 
     * @param int $announcementId
     * @param array $data Announcement data to update
     * @return array|null
     */
    public function updateAnnouncement(int $announcementId, array $data): ?array
    {
        return $this->makeRequest('PUT', "/admin/announcements/{$announcementId}", $data);
    }

    /**
     * Delete announcement
     * 
     * @param int $announcementId
     * @return array|null
     */
    public function deleteAnnouncement(int $announcementId): ?array
    {
        return $this->makeRequest('DELETE', "/admin/announcements/{$announcementId}");
    }

    /**
     * Toggle announcement status (enable/disable)
     * 
     * @param int $announcementId
     * @return array|null
     */
    public function toggleAnnouncementStatus(int $announcementId): ?array
    {
        return $this->makeRequest('POST', "/admin/announcements/{$announcementId}/toggle-status", []);
    }

    // ========================= SUPPORT TICKETS =========================

    /**
     * Get paginated list of support tickets with optional filters
     * 
     * @param array $filters Filter parameters (status, category, page, per_page)
     * @return array|null
     */
    public function getSupportTickets(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/support-tickets', null, $filters);
    }

    /**
     * Get single support ticket details
     * 
     * @param int $ticketId
     * @return array|null
     */
    public function getSupportTicket(int $ticketId): ?array
    {
        return $this->makeRequest('GET', "/admin/support-tickets/{$ticketId}");
    }

    /**
     * Reply to a support ticket
     * 
     * @param int $ticketId
     * @param string $message Reply message
     * @return array|null
     */
    public function replyToTicket(int $ticketId, string $message): ?array
    {
        return $this->makeRequest('POST', "/admin/support-tickets/{$ticketId}/reply", [
            'message' => $message
        ]);
    }

    /**
     * Resolve a support ticket
     * 
     * @param int $ticketId
     * @return array|null
     */
    public function resolveTicket(int $ticketId): ?array
    {
        return $this->makeRequest('POST', "/admin/support-tickets/{$ticketId}/resolve");
    }

    /**
     * Close a support ticket
     * 
     * @param int $ticketId
     * @param string|null $resolutionNote Optional resolution note
     * @return array|null
     */
    public function closeTicket(int $ticketId, ?string $resolutionNote = null): ?array
    {
        $data = [];
        if ($resolutionNote) $data['resolution_note'] = $resolutionNote;
        return $this->makeRequest('POST', "/admin/support-tickets/{$ticketId}/close", $data);
    }

    /**
     * Assign ticket to admin user
     * 
     * @param int $ticketId
     * @param int $adminId Admin user ID to assign to
     * @return array|null
     */
    public function assignTicket(int $ticketId, int $adminId): ?array
    {
        return $this->makeRequest('POST', "/admin/support-tickets/{$ticketId}/assign", [
            'assigned_to' => $adminId
        ]);
    }

    // ========================= SUSPICIOUS ACTIVITY =========================

    /**
     * Get suspicious activity flags with optional filters
     * 
     * @param array $filters Filter parameters (status, page, per_page)
     * @return array|null
     */
    public function getSuspiciousActivityFlags(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/reports/suspicious-activity', null, $filters);
    }

    /**
     * Get single suspicious activity flag details
     * 
     * @param int $flagId
     * @return array|null
     */
    public function getSuspiciousActivityFlag(int $flagId): ?array
    {
        return $this->makeRequest('GET', "/admin/reports/suspicious-activity/{$flagId}");
    }

    /**
     * Dismiss a suspicious activity flag
     * 
     * @param int $flagId
     * @param string $reason Mandatory reason for dismissal
     * @return array|null
     */
    public function dismissSuspiciousActivityFlag(int $flagId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/reports/suspicious-activity/{$flagId}/dismiss", [
            'reason' => $reason
        ]);
    }

    /**
     * Escalate a suspicious activity flag
     * 
     * @param int $flagId
     * @param string $reason Mandatory reason for escalation
     * @return array|null
     */
    public function escalateSuspiciousActivityFlag(int $flagId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/reports/suspicious-activity/{$flagId}/escalate", [
            'reason' => $reason
        ]);
    }

    // ========================= ACTIVE INVESTMENTS =========================

    /**
     * Get active investments with optional filters
     * 
     * @param array $filters Filter parameters (status, package_id, user_id, page, per_page)
     * @return array|null
     */
    public function getInvestments(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/investments', null, $filters);
    }

    /**
     * Get single investment details
     * 
     * @param int $investmentId
     * @return array|null
     */
    public function getInvestment(int $investmentId): ?array
    {
        return $this->makeRequest('GET', "/admin/investments/{$investmentId}");
    }

    /**
     * Trigger manual payout for an investment
     * 
     * @param int $investmentId
     * @return array|null
     */
    public function triggerManualPayout(int $investmentId): ?array
    {
        return $this->makeRequest('POST', "/admin/investments/{$investmentId}/trigger-payout", []);
    }

    /**
     * Override payout amount for an investment
     * 
     * @param int $investmentId
     * @param float $amount
     * @param string $reason
     * @return array|null
     */
    public function overridePayoutAmount(int $investmentId, float $amount, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/investments/{$investmentId}/override-payout", [
            'amount' => $amount,
            'reason' => $reason
        ]);
    }

    /**
     * Cancel an active investment
     * 
     * @param int $investmentId
     * @param string $reason
     * @return array|null
     */
    public function cancelInvestment(int $investmentId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/investments/{$investmentId}/cancel", [
            'reason' => $reason
        ]);
    }

    /**
     * Get copy trading positions with filters
     * 
     * @param array $filters
     * @return array|null
     */
    public function getCopyTradingPositions(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/copy-trading/positions', null, $filters);
    }

    /**
     * Get a specific copy trading position
     * 
     * @param int $positionId
     * @return array|null
     */
    public function getCopyTradingPosition(int $positionId): ?array
    {
        return $this->makeRequest('GET', "/admin/copy-trading/positions/{$positionId}");
    }

    /**
     * Force close a copy trading position
     * 
     * @param int $positionId
     * @param string $reason
     * @return array|null
     */
    public function forceClosePosition(int $positionId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/copy-trading/positions/{$positionId}/force-close", [
            'reason' => $reason
        ]);
    }

    /**
     * Pause a trader (prevents new followers)
     * 
     * @param int $traderId
     * @param string $reason
     * @return array|null
     */
    public function pauseTrader(int $traderId, string $reason): ?array
    {
        return $this->makeRequest('POST', "/admin/copy-trading/traders/{$traderId}/pause", [
            'reason' => $reason
        ]);
    }

    /**
     * Resume a paused trader
     * 
     * @param int $traderId
     * @return array|null
     */
    public function resumeTrader(int $traderId): ?array
    {
        return $this->makeRequest('POST', "/admin/copy-trading/traders/{$traderId}/resume", []);
    }

    /**
     * Get all traders with optional filters
     * 
     * @param array $filters Filter parameters (search, status, sort, direction, page, per_page)
     * @return array|null
     */
    public function getTraders(array $filters = []): ?array
    {
        return $this->makeRequest('GET', '/admin/copy-trading/traders', null, $filters);
    }
}

