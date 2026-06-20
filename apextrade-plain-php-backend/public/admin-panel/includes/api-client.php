<?php
/**
 * Admin API Client
 * Handles all API communication for the admin panel
 */
class AdminApiClient {
    private $baseUrl;
    private $token;
    
    public function __construct() {
        // Get base URL from environment or use default
        $this->baseUrl = rtrim(getenv('APP_URL') ?: 'http://localhost:8081', '/') . '/api/v1';
        $this->token = $_SESSION['admin_token'] ?? null;
    }
    
    /**
     * Make HTTP request to API
     */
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
            case 'GET':
            default:
                // GET is default
                break;
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception('API request failed: ' . $error);
        }
        
        curl_close($ch);
        
        // Handle 401 Unauthorized - session expired
        if ($httpCode === 401) {
            session_destroy();
            header('Location: index.php?expired=1');
            exit;
        }
        
        $result = json_decode($response, true);
        
        // Check for API errors
        if ($httpCode >= 400) {
            $errorMsg = $result['message'] ?? 'API request failed';
            throw new Exception($errorMsg);
        }
        
        return $result;
    }
    
    // ============================================
    // Dashboard
    // ============================================
    
    public function getDashboard() {
        return $this->makeRequest('GET', '/admin/dashboard');
    }
    
    // ============================================
    // Users
    // ============================================
    
    public function getUsers($params = []) {
        $query = http_build_query($params);
        $endpoint = '/admin/users' . ($query ? '?' . $query : '');
        return $this->makeRequest('GET', $endpoint);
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
    
    // ============================================
    // KYC
    // ============================================
    
    public function getPendingKyc() {
        return $this->makeRequest('GET', '/admin/kyc/pending');
    }
    
    public function getAllKyc($params = []) {
        $query = http_build_query($params);
        $endpoint = '/admin/kyc/all' . ($query ? '?' . $query : '');
        return $this->makeRequest('GET', $endpoint);
    }
    
    public function getKyc($id) {
        return $this->makeRequest('GET', "/admin/kyc/{$id}");
    }
    
    public function approveKyc($id, $notes = null) {
        $data = [];
        if ($notes) {
            $data['admin_notes'] = $notes;
        }
        return $this->makeRequest('POST', "/admin/kyc/{$id}/approve", $data);
    }
    
    public function rejectKyc($id, $notes) {
        return $this->makeRequest('POST', "/admin/kyc/{$id}/reject", [
            'admin_notes' => $notes
        ]);
    }
    
    // ============================================
    // Deposit Addresses
    // ============================================
    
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
