<?php

namespace App\Core;

/**
 * API Client
 * 
 * Handles all communication with the plain PHP backend API
 * using cURL with proper headers and authentication
 */
class ApiClient
{
    private string $baseUrl;
    private int $timeout = 30;
    
    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }
    
    public function get(string $endpoint, array $params = []): array
    {
        $url = $this->baseUrl . $endpoint;
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        return $this->request('GET', $url);
    }
    
    public function post(string $endpoint, array $data = [], bool $multipart = false): array
    {
        $url = $this->baseUrl . $endpoint;
        return $this->request('POST', $url, $data, $multipart);
    }
    
    public function put(string $endpoint, array $data = []): array
    {
        $url = $this->baseUrl . $endpoint;
        return $this->request('PUT', $url, $data);
    }
    
    public function delete(string $endpoint): array
    {
        $url = $this->baseUrl . $endpoint;
        return $this->request('DELETE', $url);
    }
    
    private function request(string $method, string $url, array $data = [], bool $multipart = false): array
    {
        error_log("API Request: $method $url");
        if (!empty($data)) {
            error_log("API Request Data: " . json_encode($data, JSON_PRETTY_PRINT));
        }
        
        $ch = curl_init();
        
        $headers = [
            'Accept: application/json',
        ];
        
        // Add Bearer token if available
        $token = Session::get('bearer_token');
        if ($token) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        
        // If not multipart, set Content-Type to JSON
        if (!$multipart) {
            $headers[] = 'Content-Type: application/json';
        }
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => config('api.ssl_verify', false), // Disable for local dev
        ]);
        
        if (in_array($method, ['POST', 'PUT', 'DELETE'])) {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if (!empty($data)) {
                if ($multipart) {
                    $postData = $this->buildMultipartData($data);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
                } else {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                }
            }
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        error_log("API Response HTTP Code: $httpCode");
        error_log("API Raw Response: $response");
        
        if ($error) {
            error_log("API CURL Error: $error");
            return [
                'success' => false,
                'error' => ['message' => "CURL Error: $error"],
                'status' => 0,
                'data' => null,
                'raw_response' => $response,
            ];
        }
        
        $decoded = json_decode($response, true);
        
        error_log("API Decoded Response: " . json_encode($decoded, JSON_PRETTY_PRINT));
        
        // Handle session token refresh on 401
        if ($httpCode === 401) {
            Session::clearAuth();
        }
        
        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'status' => $httpCode,
            'data' => $decoded['data'] ?? null,
            'error' => $decoded['error'] ?? $decoded ?? null,
            'raw_response' => $response,
        ];
    }
    
    private function buildMultipartData(array $data): array
    {
        $multipart = [];
        
        foreach ($data as $key => $value) {
            if (is_array($value) && isset($value['tmp_name'], $value['name'], $value['type'])) {
                // File upload
                $multipart[$key] = new \CURLFile($value['tmp_name'], $value['type'], $value['name']);
            } else {
                // Regular field
                $multipart[$key] = $value;
            }
        }
        
        return $multipart;
    }
}
