<?php

/**
 * Input Sanitization and Validation Helpers
 * 
 * Provides functions for sanitizing and validating user input
 * to prevent XSS, SQL injection, and other attacks
 */

if (!function_exists('sanitizeString')) {
    /**
     * Sanitize a string input
     * Removes tags and trims whitespace
     */
    function sanitizeString(string $value): string
    {
        // Remove HTML tags
        $value = strip_tags($value);
        
        // Trim whitespace
        $value = trim($value);
        
        return $value;
    }
}

if (!function_exists('sanitizeEmail')) {
    /**
     * Sanitize and validate email address
     */
    function sanitizeEmail(string $value): string
    {
        $value = trim(strtolower($value));
        
        // Use filter_var for validation
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return '';
        }
        
        return $value;
    }
}

if (!function_exists('sanitizeInt')) {
    /**
     * Sanitize integer input
     */
    function sanitizeInt(mixed $value): int
    {
        return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }
}

if (!function_exists('sanitizeFloat')) {
    /**
     * Sanitize float input
     */
    function sanitizeFloat(mixed $value): float
    {
        return (float) filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }
}

if (!function_exists('sanitizeUrl')) {
    /**
     * Sanitize and validate URL
     */
    function sanitizeUrl(string $value): string
    {
        $value = trim($value);
        
        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            return '';
        }
        
        return $value;
    }
}

if (!function_exists('sanitizeFilename')) {
    /**
     * Sanitize filename to prevent directory traversal attacks
     */
    function sanitizeFilename(string $value): string
    {
        // Remove any path components
        $value = basename($value);
        
        // Remove special characters except . and -
        $value = preg_replace('/[^a-zA-Z0-9._-]/', '', $value);
        
        return $value;
    }
}

if (!function_exists('validateInput')) {
    /**
     * Validate input against a set of rules
     * 
     * @param mixed $value The value to validate
     * @param string $type The validation type (required, email, url, int, float, min, max, length)
     * @param mixed $param Optional parameter for validation (e.g., min value, max length)
     * @return bool
     */
    function validateInput(mixed $value, string $type, mixed $param = null): bool
    {
        switch ($type) {
            case 'required':
                return !empty($value) && (is_string($value) ? strlen(trim($value)) > 0 : true);
            
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
            
            case 'url':
                return filter_var($value, FILTER_VALIDATE_URL) !== false;
            
            case 'int':
                return filter_var($value, FILTER_VALIDATE_INT) !== false;
            
            case 'float':
                return filter_var($value, FILTER_VALIDATE_FLOAT) !== false;
            
            case 'min':
                return (int) $value >= (int) $param;
            
            case 'max':
                return (int) $value <= (int) $param;
            
            case 'length':
                return strlen((string) $value) === (int) $param;
            
            case 'minLength':
                return strlen((string) $value) >= (int) $param;
            
            case 'maxLength':
                return strlen((string) $value) <= (int) $param;
            
            default:
                return false;
        }
    }
}
