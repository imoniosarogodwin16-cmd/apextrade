<?php

/**
 * Validation Helper Functions
 * 
 * Provides input validation utilities for forms
 */

if (!function_exists('validateEmail')) {
    /**
     * Validate email format
     */
    function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}

if (!function_exists('validatePassword')) {
    /**
     * Validate password (minimum 8 characters)
     */
    function validatePassword(string $password): bool
    {
        return strlen($password) >= 8;
    }
}

if (!function_exists('validateNumeric')) {
    /**
     * Validate numeric value
     */
    function validateNumeric(mixed $value): bool
    {
        return is_numeric($value);
    }
}

if (!function_exists('validateRequired')) {
    /**
     * Validate required field
     */
    function validateRequired(mixed $value): bool
    {
        if (is_null($value)) {
            return false;
        }
        
        if (is_string($value)) {
            return trim($value) !== '';
        }
        
        return !empty($value);
    }
}

if (!function_exists('validateAllocation')) {
    /**
     * Validate allocation amount (minimum $10)
     */
    function validateAllocation(mixed $amount): bool
    {
        return validateNumeric($amount) && floatval($amount) >= 10;
    }
}

if (!function_exists('validateStopLoss')) {
    /**
     * Validate stop loss percentage (1-50%)
     */
    function validateStopLoss(mixed $percentage): bool
    {
        if (!validateNumeric($percentage)) {
            return false;
        }
        
        $value = floatval($percentage);
        return $value >= 1 && $value <= 50;
    }
}
