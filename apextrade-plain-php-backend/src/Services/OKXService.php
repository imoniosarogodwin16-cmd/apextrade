<?php

namespace ApexTrade\Services;

/**
 * OKXService - Integrates with OKX Copy Trading API
 * 
 * Handles:
 * - Public API endpoints (no auth required for leaderboard)
 * - Rate limit handling with exponential backoff
 * - Timeout handling (5 second limit)
 * - Error logging
 */
class OKXService
{
    private string $apiKey;
    private string $apiSecret;
    private string $passphrase;
    private string $baseUrl;
    private int $timeout = 5;
    private int $maxRetries = 3;
    
    public function __construct(string $apiKey = '', string $apiSecret = '', string $passphrase = '', string $baseUrl = 'https://www.okx.com')
    {
        $this->apiKey = $apiKey;
        $this->apiSecret = $apiSecret;
        $this->passphrase = $passphrase;
        $this->baseUrl = rtrim($baseUrl, '/');
    }
    
    /**
     * Get leaderboard of top lead traders (PUBLIC - no auth required)
     * 
     * @param array $params Query parameters
     * @return array API response with success flag
     */
    public function getLeaderboard(array $params = []): array
    {
        $defaults = [
            'instType' => 'SWAP' // SWAP (futures) or SPOT
        ];
        
        $params = array_merge($defaults, $params);
        
        // Public endpoint - no authentication required
        return $this->request('/api/v5/copytrading/public-lead-traders', $params, false);
    }
    
    /**
     * Get detailed lead trader information (PUBLIC - no auth required)
     * 
     * @param string $uniqueCode OKX lead trader unique code
     * @return array Trader details
     */
    public function getTraderDetails(string $uniqueCode): array
    {
        // Public endpoint - no authentication required
        return $this->request('/api/v5/copytrading/public-lead-traders', [
            'uniqueCode' => $uniqueCode
        ], false);
    }
    
    /**
     * Execute API request with rate limit handling and retries
     * 
     * @param string $endpoint API endpoint path
     * @param array $params Query parameters
     * @param bool $requiresAuth Whether endpoint requires authentication
     * @return array ['success' => bool, 'data' => array|null, 'error' => string|null]
     */
    private function request(string $endpoint, array $params = [], bool $requiresAuth = false): array
    {
        $attempt = 0;
        
        while ($attempt < $this->maxRetries) {
            $attempt++;
            
            try {
                // Build URL
                $url = $this->baseUrl . $endpoint;
                if (!empty($params)) {
                    $url .= '?' . http_build_query($params);
                }
                
                // Prepare headers
                $headers = [
                    'Content-Type: application/json',
                    'Accept: application/json'
                ];
                
                // Add authentication headers if required
                if ($requiresAuth && !empty($this->apiKey)) {
                    $timestamp = (string)(time() * 1000);
                    $method = 'GET';
                    $requestPath = $endpoint . (!empty($params) ? '?' . http_build_query($params) : '');
                    
                    // OKX signature: timestamp + method + requestPath + body
                    $signString = $timestamp . $method . $requestPath;
                    $signature = base64_encode(hash_hmac('sha256', $signString, $this->apiSecret, true));
                    
                    $headers[] = 'OK-ACCESS-KEY: ' . $this->apiKey;
                    $headers[] = 'OK-ACCESS-SIGN: ' . $signature;
                    $headers[] = 'OK-ACCESS-TIMESTAMP: ' . $timestamp;
                    $headers[] = 'OK-ACCESS-PASSPHRASE: ' . $this->passphrase;
                }
                
                // Execute request
                $response = $this->executeHttpRequest($url, $headers);
                
                // Check for rate limit (HTTP 429)
                if ($response['status'] === 429) {
                    if ($attempt < $this->maxRetries) {
                        $this->handleRateLimit($attempt);
                        continue; // Retry
                    }
                    
                    $this->log('ERROR', 'Rate limit exceeded after max retries', [
                        'endpoint' => $endpoint,
                        'attempts' => $attempt
                    ]);
                    
                    return [
                        'success' => false,
                        'data' => null,
                        'error' => 'Rate limit exceeded'
                    ];
                }
                
                // Check for other errors
                if ($response['status'] >= 400) {
                    $this->log('ERROR', 'API error response', [
                        'endpoint' => $endpoint,
                        'status' => $response['status'],
                        'body' => $response['body']
                    ]);
                    
                    return [
                        'success' => false,
                        'data' => null,
                        'error' => 'API error: HTTP ' . $response['status']
                    ];
                }
                
                // Parse response
                $data = json_decode($response['body'], true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $this->log('ERROR', 'Invalid JSON response', [
                        'endpoint' => $endpoint,
                        'json_error' => json_last_error_msg()
                    ]);
                    
                    return [
                        'success' => false,
                        'data' => null,
                        'error' => 'Invalid JSON response'
                    ];
                }
                
                // Check OKX response format
                if (!isset($data['code']) || $data['code'] !== '0') {
                    $errorMsg = $data['msg'] ?? 'Unknown error';
                    
                    $this->log('WARNING', 'OKX API error', [
                        'endpoint' => $endpoint,
                        'code' => $data['code'] ?? null,
                        'msg' => $errorMsg
                    ]);
                    
                    return [
                        'success' => false,
                        'data' => null,
                        'error' => $errorMsg
                    ];
                }
                
                // Success
                return [
                    'success' => true,
                    'data' => $data['data'] ?? [],
                    'error' => null
                ];
                
            } catch (\Exception $e) {
                $this->log('ERROR', 'Request exception', [
                    'endpoint' => $endpoint,
                    'attempt' => $attempt,
                    'error' => $e->getMessage()
                ]);
                
                if ($attempt >= $this->maxRetries) {
                    return [
                        'success' => false,
                        'data' => null,
                        'error' => 'Request failed: ' . $e->getMessage()
                    ];
                }
                
                // Retry after delay
                sleep(1);
            }
        }
        
        return [
            'success' => false,
            'data' => null,
            'error' => 'Max retries exceeded'
        ];
    }
    
    /**
     * Execute HTTP request with timeout
     * 
     * @param string $url Full URL with query string
     * @param array $headers HTTP headers
     * @return array ['status' => int, 'body' => string]
     */
    private function executeHttpRequest(string $url, array $headers = []): array
    {
        $ch = curl_init();
        
        $defaultHeaders = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];
        
        $headers = array_merge($defaultHeaders, $headers);
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($body === false) {
            throw new \Exception('cURL error: ' . $error);
        }
        
        return [
            'status' => $status,
            'body' => $body
        ];
    }
    
    /**
     * Handle rate limit with exponential backoff
     * 
     * Implements delays: 1s, 2s, 4s, 8s
     * 
     * @param int $attempt Current attempt number (1-based)
     * @return void
     */
    private function handleRateLimit(int $attempt): void
    {
        // Exponential backoff: 2^(attempt-1) seconds
        $delay = pow(2, $attempt - 1);
        
        $this->log('WARNING', 'Rate limit hit, backing off', [
            'attempt' => $attempt,
            'delay_seconds' => $delay
        ]);
        
        sleep($delay);
    }
    
    /**
     * Log message to file
     * 
     * @param string $level Log level (INFO, WARNING, ERROR)
     * @param string $message Log message
     * @param array $context Additional context
     * @return void
     */
    private function log(string $level, string $message, array $context = []): void
    {
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        
        $logFile = $logDir . '/okx.log';
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' - ' . json_encode($context) : '';
        $logEntry = "[{$timestamp}] {$level}: {$message}{$contextStr}\n";
        
        @file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}
