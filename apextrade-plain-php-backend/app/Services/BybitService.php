<?php

namespace ApexTrade\Services;

use Exception;

/**
 * BybitService
 * 
 * Handles integration with Bybit Copy Trading API with rate limiting,
 * timeout handling, and comprehensive error logging.
 */
class BybitService
{
    private string $apiKey;
    private string $apiSecret;
    private string $baseUrl;
    private int $timeout = 5; // 5 second timeout
    private int $maxRetries = 3;
    private array $backoffDelays = [1, 2, 4, 8]; // Exponential backoff in seconds
    private string $logFile;

    /**
     * Initialize Bybit service with API credentials
     * 
     * @param string $apiKey Bybit API key
     * @param string $apiSecret Bybit API secret
     * @param string|null $baseUrl Base URL for Bybit API (defaults to production)
     */
    public function __construct(string $apiKey, string $apiSecret, ?string $baseUrl = null)
    {
        $this->apiKey = $apiKey;
        $this->apiSecret = $apiSecret;
        $this->baseUrl = $baseUrl ?? 'https://api.bybit.com';
        $this->logFile = __DIR__ . '/../../storage/logs/bybit.log';
        
        // Ensure log directory exists
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }

    /**
     * Get leaderboard of top traders from Bybit Copy Trading API
     * 
     * @param array $params Query parameters (limit, offset, sort, timeframe)
     * @return array API response with trader list
     * @throws Exception If API call fails after all retries
     */
    public function getLeaderboard(array $params = []): array
    {
        $defaults = [
            'limit' => 20,
            'offset' => 0,
            'sort' => 'roi',
            'timeframe' => '30d',
        ];
        
        $params = array_merge($defaults, $params);
        
        try {
            return $this->request('/v5/copytrading/list-traders', $params);
        } catch (Exception $e) {
            $this->log('ERROR', 'Failed to fetch leaderboard', [
                'error' => $e->getMessage(),
                'params' => $params
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => []
            ];
        }
    }

    /**
     * Get detailed trader information from Bybit Copy Trading API
     * 
     * @param string $traderId Bybit trader ID
     * @return array Trader details
     * @throws Exception If API call fails after all retries
     */
    public function getTraderDetails(string $traderId): array
    {
        $params = [
            'traderId' => $traderId
        ];
        
        try {
            return $this->request('/v5/copytrading/trader-details', $params);
        } catch (Exception $e) {
            $this->log('ERROR', 'Failed to fetch trader details', [
                'error' => $e->getMessage(),
                'traderId' => $traderId
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Execute API request with rate limit handling and timeout
     * 
     * @param string $endpoint API endpoint path
     * @param array $params Query parameters
     * @return array API response
     * @throws Exception If request fails after all retries
     */
    private function request(string $endpoint, array $params = []): array
    {
        $attempt = 0;
        $lastError = null;
        
        while ($attempt < $this->maxRetries) {
            try {
                $attempt++;
                
                // Sign the request
                $signedParams = $this->signRequest($params);
                
                // Build URL with query parameters
                $url = $this->baseUrl . $endpoint . '?' . http_build_query($signedParams);
                
                // Initialize cURL
                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => $this->timeout,
                    CURLOPT_HTTPHEADER => [
                        'Content-Type: application/json',
                        'X-BAPI-API-KEY: ' . $this->apiKey,
                    ],
                ]);
                
                // Execute request
                $startTime = microtime(true);
                $response = curl_exec($ch);
                $duration = microtime(true) - $startTime;
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);
                
                // Log request details
                $this->log('INFO', 'API request', [
                    'endpoint' => $endpoint,
                    'attempt' => $attempt,
                    'duration' => round($duration, 3) . 's',
                    'http_code' => $httpCode
                ]);
                
                // Handle cURL errors
                if ($curlError) {
                    throw new Exception("cURL error: {$curlError}");
                }
                
                // Handle timeout
                if ($duration >= $this->timeout) {
                    throw new Exception("Request timeout after {$this->timeout}s");
                }
                
                // Parse response
                $data = json_decode($response, true);
                
                if ($data === null) {
                    throw new Exception('Invalid JSON response');
                }
                
                // Handle rate limiting (HTTP 429)
                if ($httpCode === 429) {
                    $this->log('WARNING', 'Rate limit exceeded', [
                        'attempt' => $attempt,
                        'max_retries' => $this->maxRetries
                    ]);
                    
                    if ($attempt < $this->maxRetries) {
                        $this->handleRateLimit($attempt);
                        continue; // Retry
                    }
                    
                    throw new Exception('Rate limit exceeded after all retries');
                }
                
                // Handle API errors
                if ($httpCode >= 400) {
                    $errorMsg = $data['retMsg'] ?? 'Unknown API error';
                    throw new Exception("API error (HTTP {$httpCode}): {$errorMsg}");
                }
                
                // Validate response structure
                if (!isset($data['retCode'])) {
                    throw new Exception('Malformed API response: missing retCode');
                }
                
                // Check API return code
                if ($data['retCode'] !== 0) {
                    $errorMsg = $data['retMsg'] ?? 'Unknown error';
                    throw new Exception("API returned error: {$errorMsg} (code: {$data['retCode']})");
                }
                
                // Success
                return [
                    'success' => true,
                    'data' => $data['result'] ?? []
                ];
                
            } catch (Exception $e) {
                $lastError = $e;
                
                // Only retry on specific errors
                if (
                    strpos($e->getMessage(), 'Rate limit') !== false ||
                    strpos($e->getMessage(), 'timeout') !== false ||
                    strpos($e->getMessage(), 'cURL error') !== false
                ) {
                    if ($attempt < $this->maxRetries) {
                        $this->log('WARNING', 'Request failed, retrying', [
                            'attempt' => $attempt,
                            'error' => $e->getMessage()
                        ]);
                        
                        // Apply exponential backoff
                        if ($attempt < count($this->backoffDelays)) {
                            sleep($this->backoffDelays[$attempt - 1]);
                        }
                        
                        continue;
                    }
                }
                
                // Non-retryable error or max retries reached
                break;
            }
        }
        
        // All retries exhausted
        throw $lastError ?? new Exception('Request failed for unknown reason');
    }

    /**
     * Handle rate limit errors with exponential backoff
     * 
     * @param int $attempt Current retry attempt number
     * @return void
     */
    private function handleRateLimit(int $attempt): void
    {
        $delayIndex = min($attempt - 1, count($this->backoffDelays) - 1);
        $delay = $this->backoffDelays[$delayIndex];
        
        $this->log('INFO', 'Applying rate limit backoff', [
            'attempt' => $attempt,
            'delay' => $delay . 's'
        ]);
        
        sleep($delay);
    }

    /**
     * Sign API request with HMAC SHA256
     * 
     * Required for authenticated Bybit API endpoints
     * 
     * @param array $params Request parameters
     * @return array Signed parameters with api_key, timestamp, and sign
     */
    private function signRequest(array $params): array
    {
        $params['api_key'] = $this->apiKey;
        $params['timestamp'] = time() * 1000; // milliseconds
        
        // Sort parameters alphabetically
        ksort($params);
        
        // Build query string
        $queryString = http_build_query($params);
        
        // Generate HMAC SHA256 signature
        $signature = hash_hmac('sha256', $queryString, $this->apiSecret);
        
        $params['sign'] = $signature;
        
        return $params;
    }

    /**
     * Log message to file with timestamp and context
     * 
     * @param string $level Log level (INFO, WARNING, ERROR)
     * @param string $message Log message
     * @param array $context Additional context data
     * @return void
     */
    private function log(string $level, string $message, array $context = []): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' - ' . json_encode($context) : '';
        $logEntry = "[{$timestamp}] {$level}: {$message}{$contextStr}\n";
        
        // Write to log file
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}
